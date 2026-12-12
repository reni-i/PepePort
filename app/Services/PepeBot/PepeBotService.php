<?php

namespace App\Services\PepeBot;

use App\Models\VillageProfile;
use App\Services\PepeBot\Contracts\LlmClientInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

class PepeBotService
{
    private const MIN_RELEVANCE_SCORE = 3;

    private const MAX_CONTENT_SEARCH_LENGTH = 2600;

    private const MAX_TOP_ENTRIES = 3;

    /**
     * Kata umum/tanya murni yang diabaikan saat tokenisasi.
     *
     * @var list<string>
     */
    private const STOP_WORDS = [
        'apa',
        'saja',
        'yang',
        'di',
        'ke',
        'dari',
        'dan',
        'atau',
        'untuk',
        'dengan',
        'bagaimana',
        'cara',
        'dimana',
        'mana',
        'bisa',
        'saya',
        'ada',
        'apakah',
        'tentang',
        'seputar',
        'mohon',
        'info',
        'tolong',
        'lihat',
        'melihat',
        'menemukan',
        'tersedia',
        'siapa',
        'berapa',
        'kapan',
        'ingin',
        'perlu',
        'ketahui',
        'jadi',
        'menjadi',
        'ini',
        'itu',
    ];

    /**
     * Token lokasi/konteks umum portal yang tidak boleh meloloskan relevansi sendirian.
     *
     * @var list<string>
     */
    private const LOCATION_TOKENS = [
        'desa',
        'pepe',
        'sedati',
        'sidoarjo',
        'jawa',
        'timur',
        'pepeport',
        'portal',
    ];

    /**
     * Kata deskriptor umum yang terlalu luas untuk menjadi satu-satunya pemicu skor.
     *
     * @var list<string>
     */
    private const GENERIC_DESCRIPTORS = [
        'nama',
        'seluruh',
        'semua',
        'daftar',
        'informasi',
        'data',
        'jenis',
        'tahun',
        'masih',
        'sekarang',
        'saat',
        'baru',
        'lama',
        'pasti',
        'resmi',
        'lengkap',
        'warga',
    ];

    /**
     * @var list<string>
     */
    private const AGGREGATE_QUERY_PHRASES = [
        'apa saja',
        'siapa saja',
        'daftar',
        'semua',
        'seluruh',
        'katalog',
        'ada berapa',
        'berapa',
        'rincian',
        'lengkap',
        'terdaftar',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const QUERY_SYNONYMS = [
        'hubungi' => ['kontak'],
        'menghubungi' => ['kontak'],
        'menghubunginya' => ['kontak'],
        'dihubungi' => ['kontak'],
        'tarif' => ['biaya'],
        'ongkos' => ['biaya'],
        'pukul' => ['jam'],
    ];

    public function __construct(
        public VillageKnowledgeRepository $knowledgeRepository,
        public ?LlmClientInterface $llmClient = null,
        public ?PromptBuilder $promptBuilder = null,
    ) {}

    /**
     * Periksa apakah integrasi AI aktif di konfigurasi dan client siap digunakan.
     */
    public function isAiReady(): bool
    {
        if (! (bool) config('pepebot.enabled', false)) {
            return false;
        }

        $provider = (string) config('pepebot.provider', 'gemini');
        $apiKey = config("pepebot.providers.{$provider}.api_key");

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return false;
        }

        return $this->llmClient !== null && $this->llmClient->isConfigured();
    }

    /**
     * Proses pertanyaan pengguna menggunakan grounding basis pengetahuan backend.
     *
     * @param  list<array{role: 'user'|'bot', content: string}>  $history
     * @return array{
     *     success: bool,
     *     answer: string,
     *     sources: list<array{
     *         title: string,
     *         url: string,
     *         category: string,
     *         is_sample: bool,
     *     }>,
     *     mode: 'ai'|'retrieval'|'fallback',
     * }
     */
    public function reply(string $message, array $history = []): array
    {
        $normalizedQuery = $this->normalize($message);
        $tokens = $this->tokenize($normalizedQuery);

        if ($tokens === []) {
            return $this->fallbackResponse();
        }

        $queryAnalysis = $this->analyzeQuery($normalizedQuery, $tokens);

        if ($queryAnalysis['core_tokens'] === []) {
            return $this->fallbackResponse();
        }

        $scoredEntries = [];

        foreach ($this->knowledgeRepository->all() as $entry) {
            $evaluation = $this->evaluateEntry($queryAnalysis, $entry);

            if ($evaluation !== null) {
                $scoredEntries[] = $evaluation;
            }
        }

        if ($scoredEntries === []) {
            return $this->fallbackResponse();
        }

        usort(
            $scoredEntries,
            static function (array $a, array $b): int {
                $scoreComparison = $b['score'] <=> $a['score'];

                if ($scoreComparison !== 0) {
                    return $scoreComparison;
                }

                $coverageComparison = $b['matched_substantive_count'] <=> $a['matched_substantive_count'];

                if ($coverageComparison !== 0) {
                    return $coverageComparison;
                }

                $verifiedComparison = (int) $b['entry']['is_verified'] <=> (int) $a['entry']['is_verified'];

                if ($verifiedComparison !== 0) {
                    return $verifiedComparison;
                }

                return $b['location_bonus'] <=> $a['location_bonus'];
            },
        );

        $selectedEntries = $this->selectBalancedTopEntries($scoredEntries, $queryAnalysis);
        $topEntries = array_map(static fn (array $item): array => $item['entry'], $selectedEntries);
        $hasUnverifiedSource = false;

        $sources = array_map(
            static function (array $entry) use (&$hasUnverifiedSource): array {
                $isSample = ! $entry['is_verified'];

                if ($isSample) {
                    $hasUnverifiedSource = true;
                }

                return [
                    'title' => $entry['title'],
                    'url' => $entry['url'],
                    'category' => $entry['category'],
                    'is_sample' => $isSample,
                ];
            },
            $topEntries,
        );

        $answer = $this->formatRetrievalAnswer($normalizedQuery, $queryAnalysis, $selectedEntries, $hasUnverifiedSource);

        if ($this->isAiReady() && $this->llmClient !== null) {
            $promptBuilder = $this->promptBuilder ?? new PromptBuilder;
            $systemPrompt = $promptBuilder->buildSystemPrompt($topEntries);
            $userPrompt = $promptBuilder->buildUserPrompt($message);

            $aiAnswer = $this->llmClient->generate($systemPrompt, $userPrompt, $history);

            if ($aiAnswer === null) {
                Log::warning('PepeBot AI generation returned null; falling back to local retrieval.', [
                    'provider' => (string) config('pepebot.provider', 'gemini'),
                    'client' => $this->llmClient::class,
                    'sources_count' => count($sources),
                    'history_count' => count($history),
                ]);
            } elseif (trim($aiAnswer) === '') {
                Log::warning('PepeBot AI generation returned empty text; falling back to local retrieval.', [
                    'provider' => (string) config('pepebot.provider', 'gemini'),
                    'client' => $this->llmClient::class,
                    'sources_count' => count($sources),
                    'history_count' => count($history),
                ]);
            } else {
                return [
                    'success' => true,
                    'answer' => trim($aiAnswer),
                    'sources' => $sources,
                    'mode' => 'ai',
                ];
            }
        }

        return [
            'success' => true,
            'answer' => $answer,
            'sources' => $sources,
            'mode' => 'retrieval',
        ];
    }

    /**
     * Respons fallback saat topik belum tersedia atau belum terverifikasi.
     *
     * @return array{
     *     success: bool,
     *     answer: string,
     *     sources: list<array{
     *         title: string,
     *         url: string,
     *         category: string,
     *         is_sample: bool,
     *     }>,
     *     mode: 'fallback',
     * }
     */
    protected function fallbackResponse(): array
    {
        $contactHint = $this->verifiedContactHint();
        $answer = 'Informasi yang Anda tanyakan belum tersedia atau belum terverifikasi dalam basis pengetahuan resmi PepePort saat ini. Silakan telusuri halaman Katalog Layanan (/layanan) atau Profil Desa (/profil-desa) melalui rujukan di bawah ini';
        $answer .= $contactHint !== null
            ? ', atau hubungi '.$contactHint.'.'
            : ', atau konfirmasi langsung ke Kantor Pemerintah Desa Pepe.';

        return [
            'success' => true,
            'answer' => $answer,
            'sources' => [
                [
                    'title' => 'Profil Resmi Desa Pepe',
                    'url' => '/profil-desa',
                    'category' => 'Profil Desa',
                    'is_sample' => false,
                ],
                [
                    'title' => 'Katalog Layanan Desa Pepe',
                    'url' => '/layanan',
                    'category' => 'Layanan Desa',
                    'is_sample' => true,
                ],
            ],
            'mode' => 'fallback',
        ];
    }

    protected function verifiedContactHint(): ?string
    {
        try {
            $profile = VillageProfile::query()
                ->where('is_verified', true)
                ->first();
        } catch (Throwable) {
            return null;
        }

        if ($profile === null) {
            return null;
        }

        $parts = array_values(array_filter([
            $profile->office_address ? 'Kantor Desa Pepe ('.$profile->office_address.')' : null,
            $profile->official_phone ? 'telepon/WhatsApp '.$profile->official_phone : null,
            $profile->official_email ? 'email '.$profile->official_email : null,
        ]));

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    protected function normalize(string $text): string
    {
        $lowercased = mb_strtolower($text);
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $lowercased) ?? $lowercased;
        $collapsed = trim((string) preg_replace('/\s+/', ' ', $cleaned));

        if ($collapsed === '') {
            return '';
        }

        return (string) preg_replace('/(?<!\p{L})budidaya(?!\p{L})/u', 'budi daya', $collapsed);
    }

    /**
     * @return list<string>
     */
    protected function tokenize(string $normalizedText): array
    {
        if ($normalizedText === '') {
            return [];
        }

        $parts = explode(' ', $normalizedText);
        $tokens = [];

        foreach ($parts as $part) {
            if (mb_strlen($part) < 2 || in_array($part, self::STOP_WORDS, true)) {
                continue;
            }

            $tokens[] = $part;
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @param  list<string>  $tokens
     * @return array{
     *     normalized_query: string,
     *     core_tokens: list<string>,
     *     substantive_tokens: list<string>,
     *     search_tokens: list<string>,
     *     location_tokens: list<string>,
     *     is_aggregate: bool,
     *     has_historical_intent: bool,
     *     has_current_intent: bool,
     *     has_cost_or_duration_intent: bool,
     *     is_person_query_without_service: bool,
     * }
     */
    protected function analyzeQuery(string $normalizedQuery, array $tokens): array
    {
        $coreTokens = [];
        $substantiveTokens = [];
        $locationTokens = [];
        $synonymTokens = [];

        foreach ($tokens as $token) {
            if (in_array($token, self::LOCATION_TOKENS, true)) {
                $locationTokens[] = $token;

                continue;
            }

            $coreTokens[] = $token;

            if (! in_array($token, self::GENERIC_DESCRIPTORS, true)) {
                $substantiveTokens[] = $token;
            }

            foreach (self::QUERY_SYNONYMS[$token] ?? [] as $synonym) {
                $synonymTokens[] = $synonym;
            }
        }

        $searchTokens = array_values(array_unique(array_merge($coreTokens, $synonymTokens)));

        $hasAggregatePhrase = false;

        foreach (self::AGGREGATE_QUERY_PHRASES as $phrase) {
            if ($this->containsPhrase($normalizedQuery, $phrase)) {
                $hasAggregatePhrase = true;
                break;
            }
        }

        $specificEntityHints = [
            'kk',
            'ktp',
            'kia',
            'akta',
            'sktm',
            'dtsen',
            'kis',
            'bpjs',
            'domisili',
            'beda nama',
            'penghasilan',
            'belum menikah',
            'kematian',
            'pindah masuk',
            'pindah keluar',
            'kepala desa',
            'sekretaris',
            'kaur',
            'kasi',
            'frozen food',
            'kerupuk',
            'kud',
        ];

        $mentionsSpecificEntity = false;

        foreach ($specificEntityHints as $hint) {
            if ($this->containsPhrase($normalizedQuery, $hint)) {
                $mentionsSpecificEntity = true;
                break;
            }
        }

        $hasHistoricalIntent = preg_match('/\b20(?:1\d|2[0-4])\b/u', $normalizedQuery) === 1;

        foreach (['historis', 'arsip', 'sejarah', 'riwayat', 'terdahulu', 'data lama', 'kondisi lama', 'masa lalu'] as $marker) {
            if ($this->containsPhrase($normalizedQuery, $marker)) {
                $hasHistoricalIntent = true;
                break;
            }
        }

        $hasCurrentIntent = false;

        foreach (['aktif', 'saat ini', 'sekarang', 'terkini', 'masih berjalan'] as $marker) {
            if ($this->containsPhrase($normalizedQuery, $marker)) {
                $hasCurrentIntent = true;
                break;
            }
        }

        $hasCostOrDurationIntent = false;

        foreach (['biaya', 'tarif', 'ongkos', 'bayar', 'gratis', 'estimasi', 'durasi'] as $marker) {
            if ($this->containsPhrase($normalizedQuery, $marker)) {
                $hasCostOrDurationIntent = true;
                break;
            }
        }

        $hasPersonQueryHint = $this->containsPhrase($normalizedQuery, 'siapa');

        $hasServiceIntentTerm = false;

        foreach (['surat', 'syarat', 'mengurus', 'membuat', 'pengajuan', 'mengajukan', 'dokumen', 'layanan', 'adminduk', 'plavon', 'akta', 'kk', 'ktp', 'kia', 'sktm', 'dtsen', 'kis', 'bpjs', 'pindah', 'kematian', 'kelahiran', 'domisili', 'usaha'] as $term) {
            if ($this->containsPhrase($normalizedQuery, $term)) {
                $hasServiceIntentTerm = true;
                break;
            }
        }

        return [
            'normalized_query' => $normalizedQuery,
            'core_tokens' => $coreTokens,
            'substantive_tokens' => $substantiveTokens,
            'search_tokens' => $searchTokens,
            'location_tokens' => $locationTokens,
            'is_aggregate' => $hasAggregatePhrase && ! $mentionsSpecificEntity,
            'has_historical_intent' => $hasHistoricalIntent,
            'has_current_intent' => $hasCurrentIntent,
            'has_cost_or_duration_intent' => $hasCostOrDurationIntent,
            'is_person_query_without_service' => $hasPersonQueryHint && ! $hasServiceIntentTerm,
        ];
    }

    /**
     * Evaluasi relevansi satu entri basis pengetahuan dengan word-boundary & pemisahan lokasi.
     *
     * @param  array{
     *     normalized_query: string,
     *     core_tokens: list<string>,
     *     substantive_tokens: list<string>,
     *     search_tokens: list<string>,
     *     location_tokens: list<string>,
     *     is_aggregate: bool,
     *     has_historical_intent: bool,
     *     has_current_intent: bool,
     *     has_cost_or_duration_intent: bool,
     *     is_person_query_without_service: bool,
     * }  $queryAnalysis
     * @param  array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content?: string|null,
     *     is_verified: bool,
     * }  $entry
     * @return array{
     *     score: int,
     *     matched_substantive_count: int,
     *     matched_substantive_tokens: list<string>,
     *     has_title_or_keyword_match: bool,
     *     location_bonus: int,
     *     domain: string,
     *     domain_group: string,
     *     entry: array{
     *         id: string,
     *         title: string,
     *         category: string,
     *         url: string,
     *         keywords: list<string>,
     *         summary: string,
     *         content?: string|null,
     *         is_verified: bool,
     *     },
     * }|null
     */
    protected function evaluateEntry(array $queryAnalysis, array $entry): ?array
    {
        $normalizedQuery = $queryAnalysis['normalized_query'];
        $title = $this->normalize($entry['title']);
        $category = $this->normalize($entry['category']);
        $summary = $this->normalize($entry['summary']);
        $keywordsText = $this->normalize(implode(' ', $entry['keywords']));
        $rawContent = $entry['content'] ?? null;
        $content = is_string($rawContent) && trim($rawContent) !== ''
            ? mb_substr($this->normalize(mb_substr($rawContent, 0, 10000)), 0, self::MAX_CONTENT_SEARCH_LENGTH)
            : '';

        $titleWords = $this->wordSet($title);
        $categoryWords = $this->wordSet($category);
        $summaryWords = $this->wordSet($summary);
        $keywordWords = $this->wordSet($keywordsText);
        $contentWords = $this->wordSet($content);

        $coreScore = 0;
        $locationBonus = 0;
        $hasPhraseMatch = false;
        $hasTitleWordMatch = false;
        $hasTitleOrKeywordMatch = false;
        $matchedSubstantiveSet = [];

        foreach ($entry['keywords'] as $keyword) {
            $normalizedKeyword = $this->normalize($keyword);

            if ($normalizedKeyword === '' || ! $this->containsPhrase($normalizedQuery, $normalizedKeyword)) {
                continue;
            }

            $kwParts = explode(' ', $normalizedKeyword);
            $kwNonLocationParts = array_values(array_filter(
                $kwParts,
                static fn (string $part): bool => $part !== '' && ! in_array($part, self::LOCATION_TOKENS, true) && ! in_array($part, self::STOP_WORDS, true),
            ));

            if ($kwNonLocationParts === []) {
                $locationBonus += 2;

                continue;
            }

            $coreScore += count($kwParts) >= 2 ? 7 : 4;
            $hasPhraseMatch = true;
            $hasTitleOrKeywordMatch = true;

            foreach ($kwNonLocationParts as $part) {
                if (in_array($part, $queryAnalysis['substantive_tokens'], true)) {
                    $matchedSubstantiveSet[$part] = true;
                }
            }
        }

        if ($title !== '' && $this->containsPhrase($normalizedQuery, $title)) {
            $titleCoreWords = array_values(array_filter(
                array_keys($titleWords),
                static fn (string $word): bool => ! in_array($word, self::LOCATION_TOKENS, true) && ! in_array($word, self::STOP_WORDS, true),
            ));

            if ($titleCoreWords !== []) {
                $coreScore += 6;
                $hasPhraseMatch = true;
                $hasTitleWordMatch = true;
                $hasTitleOrKeywordMatch = true;
            }
        }

        foreach ($queryAnalysis['search_tokens'] as $token) {
            $isSubstantiveQueryToken = in_array($token, $queryAnalysis['substantive_tokens'], true);
            $matchedThisToken = false;

            if (isset($titleWords[$token])) {
                $coreScore += $isSubstantiveQueryToken ? 4 : 1;
                $matchedThisToken = true;
                if ($isSubstantiveQueryToken) {
                    $hasTitleWordMatch = true;
                }
                $hasTitleOrKeywordMatch = true;
            }

            if (isset($keywordWords[$token])) {
                $coreScore += $isSubstantiveQueryToken ? 3 : 1;
                $matchedThisToken = true;
                $hasTitleOrKeywordMatch = true;
            }

            if (isset($categoryWords[$token])) {
                $coreScore += $isSubstantiveQueryToken ? 2 : 0;
                if ($isSubstantiveQueryToken) {
                    $matchedThisToken = true;
                }
            }

            if (isset($summaryWords[$token])) {
                $coreScore += $isSubstantiveQueryToken ? 1 : 0;
                $matchedThisToken = true;
            }

            if ($content !== '' && isset($contentWords[$token])) {
                $coreScore += $isSubstantiveQueryToken ? 1 : 0;
                $matchedThisToken = true;
            }

            if ($matchedThisToken && $isSubstantiveQueryToken) {
                $matchedSubstantiveSet[$token] = true;
            }
        }

        foreach ($queryAnalysis['location_tokens'] as $locToken) {
            if (isset($titleWords[$locToken]) || isset($keywordWords[$locToken]) || isset($summaryWords[$locToken])) {
                $locationBonus++;
            }
        }

        $matchedSubstantiveTokens = array_keys($matchedSubstantiveSet);
        $matchedSubstantiveCount = count($matchedSubstantiveTokens);
        $totalSubstantiveCount = count($queryAnalysis['substantive_tokens']);

        if ($matchedSubstantiveCount === 0) {
            return null;
        }

        if ($coreScore < self::MIN_RELEVANCE_SCORE && ! ($matchedSubstantiveCount >= 2 && $coreScore >= 2)) {
            return null;
        }

        $isAggregateExplicitDomainMatch = in_array($entry['id'], [
            'layanan-katalog',
            'perangkat-desa',
            'potensi-desa',
            'potensi-historis',
            'umkm-katalog',
        ], true) && $hasTitleOrKeywordMatch && array_intersect($matchedSubstantiveTokens, [
            'umkm',
            'usaha',
            'layanan',
            'administrasi',
            'perangkat',
            'pejabat',
            'potensi',
            'historis',
            'arsip',
        ]) !== [];

        if (
            $totalSubstantiveCount >= 3
            && $matchedSubstantiveCount === 1
            && ! $hasPhraseMatch
            && ! $hasTitleWordMatch
            && ! $isAggregateExplicitDomainMatch
        ) {
            return null;
        }

        $domain = $this->classifyDomain($entry['id'], $entry['category']);

        if (
            $queryAnalysis['is_person_query_without_service']
            && str_starts_with($entry['id'], 'service:')
            && ! $hasTitleWordMatch
            && ! $hasPhraseMatch
        ) {
            return null;
        }

        if (
            $domain === 'potensi_historis'
            && $queryAnalysis['has_current_intent']
            && ! $queryAnalysis['has_historical_intent']
        ) {
            $specificHistoricalTokens = array_filter(
                $matchedSubstantiveTokens,
                static fn (string $token): bool => ! in_array($token, ['potensi', 'aktif', 'saat'], true)
                    && isset($titleWords[$token]),
            );

            if ($specificHistoricalTokens === []) {
                return null;
            }
        }

        $domainGroup = $this->classifyDomainGroup($entry['id']);
        $intentAdjustment = $this->computeIntentAdjustment(
            $queryAnalysis,
            $entry,
            $domain,
            $hasPhraseMatch,
            $hasTitleWordMatch,
        );

        return [
            'score' => $coreScore + $intentAdjustment,
            'matched_substantive_count' => $matchedSubstantiveCount,
            'matched_substantive_tokens' => $matchedSubstantiveTokens,
            'has_title_or_keyword_match' => $hasTitleOrKeywordMatch,
            'location_bonus' => $locationBonus,
            'domain' => $domain,
            'domain_group' => $domainGroup,
            'entry' => $entry,
        ];
    }

    protected function containsPhrase(string $normalizedHaystack, string $normalizedPhrase): bool
    {
        if ($normalizedHaystack === '' || $normalizedPhrase === '') {
            return false;
        }

        return str_contains(" {$normalizedHaystack} ", " {$normalizedPhrase} ");
    }

    /**
     * @return array<string, true>
     */
    protected function wordSet(string $normalizedText): array
    {
        if ($normalizedText === '') {
            return [];
        }

        $set = [];

        foreach (explode(' ', $normalizedText) as $part) {
            if ($part !== '') {
                $set[$part] = true;
            }
        }

        return $set;
    }

    protected function classifyDomain(string $entryId, string $category): string
    {
        if ($entryId === 'profil-desa') {
            return 'profil';
        }

        if ($entryId === 'layanan-katalog') {
            return 'layanan_katalog';
        }

        if (str_starts_with($entryId, 'service:')) {
            return str_contains(mb_strtolower($category), 'plavon')
                ? 'layanan_plavon'
                : 'layanan_kantor';
        }

        if ($entryId === 'perangkat-desa' || str_starts_with($entryId, 'perangkat:')) {
            return 'perangkat';
        }

        if ($entryId === 'potensi-desa' || str_starts_with($entryId, 'potensi:')) {
            return 'potensi_aktif';
        }

        if ($entryId === 'potensi-historis' || str_starts_with($entryId, 'potensi-historis:')) {
            return 'potensi_historis';
        }

        if ($entryId === 'umkm-katalog' || str_starts_with($entryId, 'umkm:')) {
            return 'umkm';
        }

        if ($entryId === 'kegiatan-indeks') {
            return 'kegiatan';
        }

        if ($entryId === 'berita-indeks') {
            return 'berita';
        }

        return 'manual:'.$entryId;
    }

    protected function classifyDomainGroup(string $entryId): string
    {
        if (str_starts_with($entryId, 'service:') || $entryId === 'layanan-katalog') {
            return 'layanan';
        }

        if ($entryId === 'perangkat-desa' || str_starts_with($entryId, 'perangkat:')) {
            return 'perangkat';
        }

        if ($entryId === 'potensi-desa' || str_starts_with($entryId, 'potensi:')) {
            return 'potensi_aktif';
        }

        if ($entryId === 'potensi-historis' || str_starts_with($entryId, 'potensi-historis:')) {
            return 'potensi_historis';
        }

        if ($entryId === 'umkm-katalog' || str_starts_with($entryId, 'umkm:')) {
            return 'umkm';
        }

        if ($entryId === 'profil-desa') {
            return 'profil';
        }

        return 'manual:'.$entryId;
    }

    /**
     * @param  array{
     *     normalized_query: string,
     *     core_tokens: list<string>,
     *     substantive_tokens: list<string>,
     *     search_tokens: list<string>,
     *     location_tokens: list<string>,
     *     is_aggregate: bool,
     *     has_historical_intent: bool,
     *     has_current_intent: bool,
     *     has_cost_or_duration_intent: bool,
     *     is_person_query_without_service: bool,
     * }  $queryAnalysis
     * @param  array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content?: string|null,
     *     is_verified: bool,
     * }  $entry
     */
    protected function computeIntentAdjustment(
        array $queryAnalysis,
        array $entry,
        string $domain,
        bool $hasPhraseMatch,
        bool $hasTitleWordMatch,
    ): int {
        $adjustment = 0;
        $entryId = $entry['id'];
        $isAggregateEntry = in_array($entryId, [
            'layanan-katalog',
            'perangkat-desa',
            'potensi-desa',
            'potensi-historis',
            'umkm-katalog',
        ], true);

        $isSpecificChildEntry = str_starts_with($entryId, 'perangkat:')
            || str_starts_with($entryId, 'umkm:')
            || str_starts_with($entryId, 'potensi:')
            || str_starts_with($entryId, 'potensi-historis:')
            || str_starts_with($entryId, 'service:');

        if ($queryAnalysis['is_aggregate'] && $isAggregateEntry) {
            $adjustment += 5;
        }

        if (! $queryAnalysis['is_aggregate'] && $isSpecificChildEntry && $hasTitleWordMatch) {
            $adjustment += 5;
        } elseif (! $queryAnalysis['is_aggregate'] && $isSpecificChildEntry && $hasPhraseMatch && ! str_starts_with($entryId, 'service:')) {
            $adjustment += 5;
        }

        if ($queryAnalysis['has_current_intent'] && ! $queryAnalysis['has_historical_intent']) {
            if ($domain === 'potensi_aktif') {
                $adjustment += 5;
            } elseif ($domain === 'potensi_historis') {
                $adjustment -= 6;
            }
        }

        if ($queryAnalysis['has_historical_intent'] && $domain === 'potensi_historis') {
            $adjustment += 5;
        }

        $explicitTriggers = $this->detectExplicitDomainTriggers($queryAnalysis['normalized_query'], '');

        if ($domain === 'umkm' && in_array('umkm', $explicitTriggers, true)) {
            $adjustment += 6;
        }

        if ($entryId === 'profil-desa') {
            $profileSignals = [
                'profil', 'alamat', 'kontak', 'telepon', 'email', 'instagram', 'kode',
                'koordinat', 'peta', 'penduduk', 'luas', 'sejarah', 'visi', 'misi',
                'jam', 'operasional', 'pelayanan', 'wilayah', 'fasilitas', 'kantor',
            ];

            $serviceSignals = [
                'surat', 'syarat', 'domisili', 'sktm', 'kk', 'ktp', 'kia', 'akta', 'dtsen', 'kis', 'bpjs', 'pindah', 'plavon',
            ];

            $matchedProfileSignals = array_intersect($queryAnalysis['substantive_tokens'], $profileSignals);

            if ($matchedProfileSignals !== [] && array_intersect($queryAnalysis['substantive_tokens'], $serviceSignals) === []) {
                $adjustment += 6;
            } elseif (! $hasTitleWordMatch && $matchedProfileSignals === []) {
                $adjustment -= 4;
            }
        }

        return $adjustment;
    }

    /**
     * Pilih maksimal 3 entri teratas dengan keseimbangan lintas domain saat relevan.
     *
     * @param  list<array{
     *     score: int,
     *     matched_substantive_count: int,
     *     matched_substantive_tokens: list<string>,
     *     has_title_or_keyword_match: bool,
     *     location_bonus: int,
     *     domain: string,
     *     domain_group: string,
     *     entry: array{
     *         id: string,
     *         title: string,
     *         category: string,
     *         url: string,
     *         keywords: list<string>,
     *         summary: string,
     *         content?: string|null,
     *         is_verified: bool,
     *     },
     * }>  $scoredEntries
     * @param  array{
     *     normalized_query: string,
     *     core_tokens: list<string>,
     *     substantive_tokens: list<string>,
     *     search_tokens: list<string>,
     *     location_tokens: list<string>,
     *     is_aggregate: bool,
     *     has_historical_intent: bool,
     *     has_current_intent: bool,
     *     has_cost_or_duration_intent: bool,
     *     is_person_query_without_service: bool,
     * }  $queryAnalysis
     * @return list<array{
     *     score: int,
     *     matched_substantive_count: int,
     *     matched_substantive_tokens: list<string>,
     *     has_title_or_keyword_match: bool,
     *     location_bonus: int,
     *     domain: string,
     *     domain_group: string,
     *     entry: array{
     *         id: string,
     *         title: string,
     *         category: string,
     *         url: string,
     *         keywords: list<string>,
     *         summary: string,
     *         content?: string|null,
     *         is_verified: bool,
     *     },
     * }>
     */
    protected function selectBalancedTopEntries(array $scoredEntries, array $queryAnalysis): array
    {
        if ($scoredEntries === []) {
            return [];
        }

        $topScore = max(1, $scoredEntries[0]['score']);
        $secondaryScoreFloor = max(5, (int) floor($topScore * 0.35));
        $primaryTokens = $scoredEntries[0]['matched_substantive_tokens'];
        $primaryGroup = $scoredEntries[0]['domain_group'];
        $explicitDomainTriggers = $this->detectExplicitDomainTriggers($queryAnalysis['normalized_query'], $primaryGroup);

        $strongSecondaryGroups = [];

        foreach ($scoredEntries as $candidate) {
            if ($candidate['domain_group'] === $primaryGroup) {
                continue;
            }

            if ($candidate['matched_substantive_count'] < 1) {
                continue;
            }

            $uncoveredTokens = array_diff($candidate['matched_substantive_tokens'], $primaryTokens);
            $meetsScoreBar = $candidate['score'] >= $secondaryScoreFloor && ($uncoveredTokens !== [] || in_array($candidate['domain_group'], $explicitDomainTriggers, true));
            $meetsExplicitTrigger = in_array($candidate['domain_group'], $explicitDomainTriggers, true)
                && $candidate['has_title_or_keyword_match']
                && $candidate['score'] >= 4;

            if ($meetsScoreBar || $meetsExplicitTrigger) {
                $strongSecondaryGroups[$candidate['domain_group']] = true;
            }
        }

        $selected = [];
        $seenKeys = [];
        $groupCounts = [];
        $hasSecondaryGroup = $strongSecondaryGroups !== [];

        foreach ($scoredEntries as $candidate) {
            $dedupeKey = 'id:'.$candidate['entry']['id'];

            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }

            $group = $candidate['domain_group'];
            $currentGroupCount = $groupCounts[$group] ?? 0;

            if (
                $hasSecondaryGroup
                && $group === $primaryGroup
                && $currentGroupCount >= 2
                && count($selected) === 2
                && $this->hasUnpickedStrongSecondaryCandidate($scoredEntries, $seenKeys, $strongSecondaryGroups, $secondaryScoreFloor, $explicitDomainTriggers)
            ) {
                continue;
            }

            $seenKeys[$dedupeKey] = true;
            $groupCounts[$group] = $currentGroupCount + 1;
            $selected[] = $candidate;

            if (count($selected) >= self::MAX_TOP_ENTRIES) {
                break;
            }
        }

        if (count($selected) < self::MAX_TOP_ENTRIES) {
            foreach ($scoredEntries as $candidate) {
                $dedupeKey = 'id:'.$candidate['entry']['id'];

                if (isset($seenKeys[$dedupeKey])) {
                    continue;
                }

                $seenKeys[$dedupeKey] = true;
                $selected[] = $candidate;

                if (count($selected) >= self::MAX_TOP_ENTRIES) {
                    break;
                }
            }
        }

        return $selected;
    }

    /**
     * @return list<string>
     */
    protected function detectExplicitDomainTriggers(string $normalizedQuery, string $primaryGroup): array
    {
        $triggers = [];

        $hasBusinessWord = $this->containsPhrase($normalizedQuery, 'umkm')
            || (
                $this->containsPhrase($normalizedQuery, 'usaha')
                && ! $this->containsPhrase($normalizedQuery, 'domisili usaha')
                && ! $this->containsPhrase($normalizedQuery, 'tata usaha')
            )
            || $this->containsPhrase($normalizedQuery, 'frozen food')
            || $this->containsPhrase($normalizedQuery, 'kerupuk')
            || $this->containsPhrase($normalizedQuery, 'kuliner');

        if ($hasBusinessWord && $primaryGroup !== 'umkm') {
            $triggers[] = 'umkm';
        }

        $hasServiceWord = $this->containsPhrase($normalizedQuery, 'layanan')
            || $this->containsPhrase($normalizedQuery, 'administrasi')
            || $this->containsPhrase($normalizedQuery, 'surat')
            || $this->containsPhrase($normalizedQuery, 'adminduk')
            || $this->containsPhrase($normalizedQuery, 'plavon');

        if ($hasServiceWord && $primaryGroup !== 'layanan') {
            $triggers[] = 'layanan';
        }

        $hasPotentialWord = $this->containsPhrase($normalizedQuery, 'potensi')
            || $this->containsPhrase($normalizedQuery, 'perikanan')
            || $this->containsPhrase($normalizedQuery, 'pertanian')
            || $this->containsPhrase($normalizedQuery, 'tambak');

        if ($hasPotentialWord && $primaryGroup !== 'potensi_aktif') {
            $triggers[] = 'potensi_aktif';
        }

        $hasOfficialWord = $this->containsPhrase($normalizedQuery, 'perangkat')
            || $this->containsPhrase($normalizedQuery, 'pejabat')
            || $this->containsPhrase($normalizedQuery, 'kepala desa');

        if ($hasOfficialWord && $primaryGroup !== 'perangkat') {
            $triggers[] = 'perangkat';
        }

        return $triggers;
    }

    /**
     * @param  list<array{
     *     score: int,
     *     has_title_or_keyword_match: bool,
     *     domain_group: string,
     *     entry: array{id: string},
     * }>  $scoredEntries
     * @param  array<string, true>  $seenKeys
     * @param  array<string, true>  $strongSecondaryGroups
     * @param  list<string>  $explicitDomainTriggers
     */
    protected function hasUnpickedStrongSecondaryCandidate(
        array $scoredEntries,
        array $seenKeys,
        array $strongSecondaryGroups,
        int $secondaryScoreFloor,
        array $explicitDomainTriggers,
    ): bool {
        foreach ($scoredEntries as $candidate) {
            $dedupeKey = 'id:'.$candidate['entry']['id'];

            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }

            if (! isset($strongSecondaryGroups[$candidate['domain_group']])) {
                continue;
            }

            if (
                $candidate['score'] >= $secondaryScoreFloor
                || (in_array($candidate['domain_group'], $explicitDomainTriggers, true) && $candidate['has_title_or_keyword_match'] && $candidate['score'] >= 4)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Format jawaban mode retrieval lokal menggunakan summary serta rincian inti dari content.
     *
     * @param  array{
     *     normalized_query: string,
     *     core_tokens: list<string>,
     *     substantive_tokens: list<string>,
     *     search_tokens: list<string>,
     *     location_tokens: list<string>,
     *     is_aggregate: bool,
     *     has_historical_intent: bool,
     *     has_current_intent: bool,
     *     has_cost_or_duration_intent: bool,
     *     is_person_query_without_service: bool,
     * }  $queryAnalysis
     * @param  list<array{
     *     score: int,
     *     matched_substantive_count: int,
     *     matched_substantive_tokens: list<string>,
     *     has_title_or_keyword_match: bool,
     *     location_bonus: int,
     *     domain: string,
     *     domain_group: string,
     *     entry: array{
     *         id: string,
     *         title: string,
     *         category: string,
     *         url: string,
     *         keywords: list<string>,
     *         summary: string,
     *         content?: string|null,
     *         is_verified: bool,
     *     },
     * }>  $selectedEntries
     */
    protected function formatRetrievalAnswer(
        string $normalizedQuery,
        array $queryAnalysis,
        array $selectedEntries,
        bool $hasUnverifiedSource,
    ): string {
        $primaryItem = $selectedEntries[0];
        $primaryEntry = $primaryItem['entry'];
        $answer = $this->formatSingleRetrievalEntry($primaryEntry, $queryAnalysis, $normalizedQuery);

        $coveredTokens = $primaryItem['matched_substantive_tokens'];
        $primaryGroup = $primaryItem['domain_group'];
        $explicitDomainTriggers = $this->detectExplicitDomainTriggers($normalizedQuery, $primaryGroup);
        $unexpandedOtherTitles = [];

        foreach (array_slice($selectedEntries, 1) as $secondaryItem) {
            $secondaryEntry = $secondaryItem['entry'];
            $secondaryGroup = $secondaryItem['domain_group'];
            $uncoveredTokens = array_diff($secondaryItem['matched_substantive_tokens'], $coveredTokens);
            $isExplicitTrigger = in_array($secondaryGroup, $explicitDomainTriggers, true);

            $isSuppressibleHistorical = $secondaryGroup === 'potensi_historis'
                && $queryAnalysis['has_current_intent']
                && ! $queryAnalysis['has_historical_intent'];

            if ($secondaryGroup !== $primaryGroup && ($uncoveredTokens !== [] || $isExplicitTrigger) && ! $isSuppressibleHistorical) {
                $secondaryBlock = $this->formatSingleRetrievalEntry($secondaryEntry, $queryAnalysis, $normalizedQuery, isSecondary: true);
                $answer .= "\n\nInformasi terkait ({$secondaryEntry['title']}): {$secondaryBlock}";
                $coveredTokens = array_values(array_unique(array_merge($coveredTokens, $secondaryItem['matched_substantive_tokens'])));
            } else {
                if (! $this->isTitleAlreadyRepresentedInAnswer($answer, $secondaryEntry)) {
                    $unexpandedOtherTitles[] = $secondaryEntry['title'];
                }
            }
        }

        if ($unexpandedOtherTitles !== []) {
            $answer .= ' Informasi terkait lainnya juga tersedia pada: '.implode(', ', $unexpandedOtherTitles).'.';
        }

        if ($hasUnverifiedSource) {
            $answer .= ' Catatan: Sebagian informasi di atas berasal dari draf/referensi portal yang belum terverifikasi dan masih menunggu konfirmasi resmi perangkat Desa Pepe.';
        }

        return $answer;
    }

    /**
     * @param  array{
     *     id: string,
     *     title: string,
     * }  $secondaryEntry
     */
    protected function isTitleAlreadyRepresentedInAnswer(string $answer, array $secondaryEntry): bool
    {
        $title = $secondaryEntry['title'];

        if (str_contains($answer, $title)) {
            return true;
        }

        if (str_starts_with($secondaryEntry['id'], 'perangkat:') && str_contains($title, ' — ')) {
            $parts = explode(' — ', $title, 2);
            $name = trim($parts[1]);

            return $name !== '' && str_contains($answer, $name);
        }

        if (str_starts_with($secondaryEntry['id'], 'potensi-historis:')) {
            $bareTitle = trim((string) preg_replace('/^\[[^\]]+\]\s*/u', '', $title));

            return $bareTitle !== '' && str_contains($answer, $bareTitle);
        }

        return false;
    }

    /**
     * @param  array{
     *     substantive_tokens: list<string>,
     *     has_cost_or_duration_intent: bool,
     * }  $queryAnalysis
     * @param  array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content?: string|null,
     *     is_verified: bool,
     * }  $entry
     */
    protected function formatSingleRetrievalEntry(
        array $entry,
        array $queryAnalysis,
        string $normalizedQuery,
        bool $isSecondary = false,
    ): string {
        $entryId = $entry['id'];
        $summary = trim($entry['summary']);
        $rawContent = is_string($entry['content'] ?? null) ? trim($entry['content']) : '';

        if ($rawContent === '') {
            if ($entryId === 'layanan-katalog' && $queryAnalysis['has_cost_or_duration_intent']) {
                return $summary.' Biaya & Estimasi Waktu: Informasi nominal biaya pasti dan estimasi durasi belum tersedia pada data layanan portal; konfirmasi ke Kantor Desa Pepe atau portal PLAVON.';
            }

            return $summary;
        }

        if ($isSecondary && str_starts_with($entryId, 'umkm:') === false && str_starts_with($entryId, 'service:') === false && str_starts_with($entryId, 'potensi') === false && str_starts_with($entryId, 'perangkat:') === false && $entryId !== 'umkm-katalog') {
            return $summary;
        }

        if (str_starts_with($entryId, 'service:')) {
            $serviceDetail = $this->extractServiceContentForRetrieval($rawContent, $normalizedQuery);

            return $serviceDetail !== '' ? $summary."\n".$serviceDetail : $summary;
        }

        if (str_starts_with($entryId, 'umkm:')) {
            $detailLines = array_values(array_filter(
                explode("\n", $rawContent),
                static fn (string $line): bool => str_starts_with($line, 'Deskripsi Usaha:') || str_starts_with($line, 'Tautan Peta'),
            ));

            return $detailLines !== [] ? $summary.' '.implode(' ', $detailLines) : $summary;
        }

        if (str_starts_with($entryId, 'potensi:') || str_starts_with($entryId, 'potensi-historis:')) {
            $extraLines = array_values(array_filter(
                explode("\n", $rawContent),
                static fn (string $line): bool => str_starts_with($line, 'Tautan Sumber:') || str_starts_with($line, 'Tahun Publikasi:'),
            ));

            return $extraLines !== [] ? $summary.' '.implode(' ', $extraLines) : $summary;
        }

        if ($entryId === 'layanan-katalog') {
            if (! $queryAnalysis['has_cost_or_duration_intent']) {
                return $summary;
            }

            $statusLines = array_values(array_filter(
                explode("\n", $rawContent),
                static fn (string $line): bool => str_starts_with($line, 'Status Biaya Layanan:') || str_starts_with($line, 'Status Estimasi Waktu:'),
            ));

            if ($statusLines !== []) {
                return $summary."\n".implode("\n", $statusLines);
            }

            return $summary.' Biaya & Estimasi Waktu: Informasi nominal biaya pasti maupun estimasi durasi tiap layanan belum tersedia pada data layanan portal; silakan konfirmasi langsung ke Kantor Desa Pepe atau cek keterangan resmi di PLAVON.';
        }

        if ($entryId === 'profil-desa') {
            $lines = explode("\n", $rawContent);
            $factLine = '';

            foreach ($lines as $line) {
                if (str_starts_with($line, 'Identitas & Kontak Terverifikasi:')) {
                    $factLine = $line;
                    break;
                }
            }

            if ($factLine !== '' && ! str_contains($summary, 'Jalan H. Soelaiman No. 1') && ! str_contains($summary, $factLine)) {
                return $summary.' '.$factLine;
            }

            return $summary;
        }

        if (in_array($entryId, ['umkm-katalog', 'perangkat-desa', 'potensi-desa', 'potensi-historis'], true)) {
            if ($isSecondary) {
                return $summary;
            }

            $additionalItems = $this->extractAdditionalAggregateItemsForRetrieval(
                $entryId,
                $summary,
                $rawContent,
                $normalizedQuery,
            );

            return $additionalItems !== '' ? $summary."\n".$additionalItems : $summary;
        }

        return $summary.' '.str_replace("\n", ' ', $rawContent);
    }

    protected function extractAdditionalAggregateItemsForRetrieval(
        string $entryId,
        string $summary,
        string $rawContent,
        string $normalizedQuery,
    ): string {
        $lines = array_values(array_filter(
            array_map('trim', explode("\n", $rawContent)),
            static fn (string $line): bool => $line !== '',
        ));

        $itemLines = [];
        $overflowLine = '';

        foreach ($lines as $line) {
            if (str_starts_with($line, '- ')) {
                $itemLines[] = $line;
            } elseif (str_starts_with($line, '... dan ')) {
                $overflowLine = $line;
            }
        }

        if ($itemLines === []) {
            return '';
        }

        $unhighlightedLines = [];

        foreach ($itemLines as $line) {
            $identifier = $this->extractAggregateItemIdentifier($entryId, $line);

            if ($identifier === '' || ! str_contains($summary, $identifier)) {
                $unhighlightedLines[] = $line;
            }
        }

        $asksDetailedMetadata = false;

        foreach (['tugas', 'uraian', 'unsur', 'sumber', 'kategori', 'tautan', 'link', 'lengkap'] as $detailHint) {
            if ($this->containsPhrase($normalizedQuery, $detailHint)) {
                $asksDetailedMetadata = true;
                break;
            }
        }

        $linesToInclude = $unhighlightedLines !== []
            ? $unhighlightedLines
            : ($asksDetailedMetadata ? $itemLines : []);

        if ($linesToInclude === []) {
            return '';
        }

        $header = $unhighlightedLines !== [] ? 'Daftar lanjutan:' : 'Rincian daftar:';
        $outputLines = [$header];
        $currentLength = mb_strlen($header);
        $maxBlockLength = 900;
        $includedCount = 0;

        foreach ($linesToInclude as $line) {
            $nextLength = $currentLength + 1 + mb_strlen($line);

            if ($nextLength > $maxBlockLength - 60) {
                $remaining = count($linesToInclude) - $includedCount;
                $outputLines[] = "... dan {$remaining} entri lainnya di rujukan halaman terkait.";
                break;
            }

            $outputLines[] = $line;
            $currentLength = $nextLength;
            $includedCount++;
        }

        if ($includedCount === count($linesToInclude) && $overflowLine !== '' && ! str_contains(implode("\n", $outputLines), '... dan ')) {
            $outputLines[] = $overflowLine;
        }

        return implode("\n", $outputLines);
    }

    protected function extractAggregateItemIdentifier(string $entryId, string $itemLine): string
    {
        $body = trim(substr($itemLine, 2));

        if ($entryId === 'potensi-historis') {
            if (preg_match('/^\[[^\]]+\]\s*([^(]+?)(?:\s*\(|$)/u', $body, $matches) === 1) {
                return trim($matches[1]);
            }

            return $body;
        }

        $parenPos = strpos($body, ' (');

        if ($parenPos !== false) {
            return trim(substr($body, 0, $parenPos));
        }

        return $body;
    }

    protected function extractServiceContentForRetrieval(string $rawContent, string $normalizedQuery): string
    {
        $lines = array_values(array_filter(
            array_map('trim', explode("\n", $rawContent)),
            static fn (string $line): bool => $line !== '',
        ));

        $subLines = [];
        $otherLines = [];

        foreach ($lines as $line) {
            if (str_starts_with($line, 'Sub-layanan ')) {
                $subLines[] = $line;
            } else {
                $otherLines[] = $line;
            }
        }

        if (count($subLines) > 1) {
            $matchedSubs = [];
            $queryTokens = $this->tokenize($normalizedQuery);

            foreach ($subLines as $subLine) {
                $colonPos = strpos($subLine, ':');
                $headerPart = $colonPos !== false ? substr($subLine, 0, $colonPos) : $subLine;
                $normHeader = $this->normalize($headerPart);

                foreach ($queryTokens as $token) {
                    if (! in_array($token, self::GENERIC_DESCRIPTORS, true) && ! in_array($token, self::LOCATION_TOKENS, true) && $this->containsPhrase($normHeader, $token)) {
                        $matchedSubs[] = $subLine;
                        break;
                    }
                }
            }

            if ($matchedSubs !== []) {
                $subLines = $matchedSubs;
            }
        }

        $orderedLines = [];

        foreach ($otherLines as $line) {
            if ($line === 'Persyaratan:' || str_starts_with($line, '- ') || str_starts_with($line, 'Persyaratan: ')) {
                $orderedLines[] = $line;
            }
        }

        foreach ($subLines as $subLine) {
            $orderedLines[] = $subLine;
        }

        foreach ($otherLines as $line) {
            if ($line !== 'Persyaratan:' && ! str_starts_with($line, '- ') && ! str_starts_with($line, 'Persyaratan: ')) {
                $orderedLines[] = $line;
            }
        }

        return implode("\n", $orderedLines);
    }
}
