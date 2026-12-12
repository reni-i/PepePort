<?php

namespace App\Services\PepeBot;

use App\Models\Umkm;
use App\Models\VillageKnowledge;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageService;
use App\Services\Portal\PublicUmkmProvider;
use App\Services\Portal\PublicVillageProfileService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyediakan basis pengetahuan terstruktur PepePort untuk grounding PepeBot.
 * Mengambil entri aktif dari tabel village_knowledges serta menyelaraskan langsung
 * data katalog layanan 8D-9B, profil/perangkat/potensi desa, dan katalog UMKM publik dari database.
 *
 * @phpstan-import-type KnowledgeOfficialItem from PublicVillageProfileService
 * @phpstan-import-type KnowledgePotentialItem from PublicVillageProfileService
 */
class VillageKnowledgeRepository
{
    public const CACHE_KEY = 'pepebot.village_knowledge.active_entries';

    private const CACHE_TTL_SECONDS = 3600;

    private const MAX_INDEX_CONTENT_CHARS = 1400;

    private const MAX_INDIVIDUAL_SUMMARY_CHARS = 500;

    private const MAX_INDIVIDUAL_CONTENT_CHARS = 1400;

    private const SEEDED_PENDING_PROFILE_CLAUSE = 'Data sejarah desa, visi dan misi, nama kepala/perangkat desa, jumlah penduduk, luas wilayah, potensi, fasilitas umum, dan jam operasional belum tersedia/masih menunggu verifikasi resmi Pemerintah Desa Pepe.';

    public function __construct(
        public ?PublicUmkmProvider $publicUmkmProvider = null,
        public ?PublicVillageProfileService $publicProfileService = null,
    ) {}

    /**
     * Ambil seluruh entri pengetahuan aktif yang tersedia untuk retrieval PepeBot.
     *
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    public function all(): array
    {
        try {
            $cached = $this->normalizeCachedEntries(Cache::get(self::CACHE_KEY));

            if ($cached !== null) {
                return $cached;
            }
        } catch (Throwable $exception) {
            Log::warning('Failed to read PepeBot knowledge cache.', [
                'exception' => $exception::class,
            ]);
        }

        try {
            $entries = $this->loadFromDatabase();
        } catch (Throwable $exception) {
            Log::warning('Failed to load PepeBot knowledge from database; using emergency fallback entries.', [
                'exception' => $exception::class,
            ]);

            return $this->defaultEntries();
        }

        try {
            Cache::put(self::CACHE_KEY, $entries, now()->addSeconds(self::CACHE_TTL_SECONDS));
        } catch (Throwable $exception) {
            Log::warning('Failed to store PepeBot knowledge cache.', [
                'exception' => $exception::class,
            ]);
        }

        return $entries;
    }

    /**
     * Hapus cache basis pengetahuan aktif agar pembacaan berikutnya mengambil data terbaru.
     */
    public function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('Failed to clear PepeBot knowledge cache.', [
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function loadFromDatabase(): array
    {
        $records = VillageKnowledge::query()
            ->where('is_active', true)
            ->orderByDesc('is_verified')
            ->orderBy('id')
            ->get();

        $entries = [];

        foreach ($records as $record) {
            $entries[] = $this->mapModel($record);
        }

        $services = VillageService::query()
            ->with([
                'subServices' => static function ($query): void {
                    $query->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->where('is_active', true)
            ->orderByDesc('is_verified')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($services as $service) {
            $entries[] = $this->mapServiceModel($service);
        }

        $entries = $this->syncServicesCatalogFeeSummary($entries, $services);

        $profileService = $this->publicProfileService ?? app(PublicVillageProfileService::class);
        $profileSnapshot = $profileService->getKnowledgeBaseSnapshot();

        $entries = $this->syncProfileSummary($entries, $profileSnapshot);
        $entries = $this->syncOfficialKnowledgeEntries($entries, $profileSnapshot);
        $entries = $this->syncPotentialKnowledgeEntries($entries, $profileSnapshot);

        $umkmProvider = $this->publicUmkmProvider ?? new PublicUmkmProvider;
        $umkmSnapshot = $umkmProvider->getKnowledgeBaseSnapshot();

        return $this->syncUmkmKnowledgeEntries($entries, $umkmSnapshot);
    }

    /**
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapModel(VillageKnowledge $record): array
    {
        return [
            'id' => $record->slug,
            'title' => $record->title,
            'category' => $record->category,
            'url' => is_string($record->reference_url) ? trim($record->reference_url) : '',
            'keywords' => $this->sanitizeKeywords($record->keywords),
            'summary' => $record->summary,
            'content' => is_string($record->content) && trim($record->content) !== '' ? $record->content : null,
            'is_verified' => (bool) $record->is_verified,
        ];
    }

    /**
     * Bangun entri pengetahuan PepeBot langsung dari record katalog layanan 8D-9B.
     *
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapServiceModel(VillageService $service): array
    {
        $isPlavon = $service->service_channel === VillageService::CHANNEL_PLAVON;
        $externalUrl = is_string($service->external_url) && trim($service->external_url) !== ''
            ? trim($service->external_url)
            : VillageService::PLAVON_URL;

        $channelInstruction = $isPlavon
            ? "Layanan Adminduk ini diajukan secara mandiri melalui portal resmi PLAVON Sidoarjo ({$externalUrl}) dengan membuat akun, login, memilih jenis pengurusan, dan mengunggah foto dokumen asli (bukan fotokopi). PepePort tidak menerima atau memproses berkas Adminduk."
            : 'Layanan Administrasi Desa ini diurus langsung di Kantor Desa Pepe dengan membawa persyaratan terkait (PepePort tidak menerima pengajuan surat atau unggahan dokumen).';

        if ($service->slug === 'pembaharuan-desil-dtsen') {
            $channelInstruction = 'Pembaharuan desil DTSEN dilakukan mandiri mengikuti panduan aplikasi Cek Bansos (App Store: Masuk/Daftar Baru, Tambah Usulan, unggah foto rumah), bukan diajukan melalui formulir PepePort.';
        }

        $verificationText = $service->is_verified
            ? 'Status layanan: Terverifikasi resmi.'
            : 'Status layanan: Belum terverifikasi resmi Pemerintah Desa Pepe.';

        $summary = "{$service->title}: {$service->short_description} {$channelInstruction} {$verificationText}";

        $contentLines = [];

        if (is_array($service->requirement_items) && $service->requirement_items !== []) {
            $contentLines[] = 'Persyaratan:';
            foreach ($service->requirement_items as $item) {
                $type = trim($item['requirement_type']) !== '' ? strtoupper($item['requirement_type']) : 'WAJIB';
                $cond = is_string($item['condition_note']) && trim($item['condition_note']) !== ''
                    ? ' — '.trim($item['condition_note'])
                    : '';
                $contentLines[] = "- [{$type}] ".trim($item['label']).$cond;
            }
        } elseif ($service->requirements !== []) {
            $contentLines[] = 'Persyaratan: '.implode('; ', $service->requirements);
        }

        foreach ($service->subServices as $sub) {
            $subReqParts = [];
            foreach ($sub->requirements as $req) {
                $rawType = trim($req['requirement_type']) !== '' ? strtoupper($req['requirement_type']) : 'WAJIB';
                $typePrefix = $rawType !== 'WAJIB' ? "[{$rawType}] " : '';
                $label = trim($req['label']);

                if ($isPlavon) {
                    $label = trim((string) preg_replace('/\s*\(dokumen asli\)$/iu', '', $label));
                }

                $cond = is_string($req['condition_note']) && trim($req['condition_note']) !== ''
                    ? ' ('.trim($req['condition_note']).')'
                    : '';
                $subReqParts[] = $typePrefix.$label.$cond;
            }

            $actionPrefix = is_string($sub->action_note) && trim($sub->action_note) !== ''
                ? 'KETENTUAN KHUSUS: '.trim($sub->action_note).' '
                : '';

            $contentLines[] = "Sub-layanan {$sub->title}: {$actionPrefix}".implode('; ', $subReqParts);
        }

        $redundantPlavonNotes = [
            'Dokumen yang diunggah harus berupa foto dokumen asli, bukan fotokopi.',
            'Pengajuan dilakukan secara mandiri melalui PLAVON Sidoarjo (https://plavon.sidoarjokab.go.id/).',
            'PepePort hanya menyediakan informasi panduan dan tidak menerima unggahan dokumen warga.',
        ];

        if (is_array($service->special_notes) && $service->special_notes !== []) {
            $specificNotes = array_values(array_filter(
                $service->special_notes,
                static fn (string $note): bool => trim($note) !== ''
                    && ! ($isPlavon && in_array(trim($note), $redundantPlavonNotes, true)),
            ));

            if ($specificNotes !== []) {
                $contentLines[] = 'Ketentuan Khusus: '.implode(' | ', $specificNotes);
            }
        }

        if ($service->procedures !== []) {
            $contentLines[] = 'Alur: '.implode(' -> ', $service->procedures);
        }

        $feeInfo = is_string($service->fee_information) && trim($service->fee_information) !== ''
            ? trim($service->fee_information)
            : null;
        $durationInfo = is_string($service->estimated_duration) && trim($service->estimated_duration) !== ''
            ? trim($service->estimated_duration)
            : null;

        if ($feeInfo === null && $durationInfo === null) {
            $contentLines[] = 'Biaya & Estimasi Waktu: Belum tersedia pada data layanan portal.';
        } else {
            $contentLines[] = 'Biaya: '.($feeInfo ?? 'Belum tersedia pada data layanan portal.');
            $contentLines[] = 'Estimasi Waktu: '.($durationInfo ?? 'Belum tersedia pada data layanan portal.');
        }

        $keywords = [
            mb_strtolower($service->title),
            str_replace('-', ' ', $service->slug),
            mb_strtolower($service->category),
            $isPlavon ? 'plavon' : 'kantor desa',
            $isPlavon ? 'adminduk' : 'administrasi desa',
        ];

        if ($service->slug === 'surat-keterangan-domisili-usaha') {
            $keywords[] = 'buka usaha';
            $keywords[] = 'membuka usaha';
            $keywords[] = 'surat izin usaha';
        }

        foreach ($service->subServices as $sub) {
            $keywords[] = mb_strtolower($sub->title);
            $keywords[] = str_replace('-', ' ', $sub->slug);
        }

        if ($service->slug === 'akta-kelahiran') {
            $keywords[] = 'f1.01';
            $keywords[] = 'f101';
            $keywords[] = 'belum masuk kk';
        }

        return [
            'id' => 'service:'.$service->slug,
            'title' => $service->title,
            'category' => $isPlavon ? 'Layanan Adminduk (PLAVON)' : 'Layanan Kantor Desa',
            'url' => $service->is_verified ? '/layanan/'.$service->slug : '/layanan',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => $summary,
            'content' => implode("\n", $contentLines),
            'is_verified' => (bool) $service->is_verified,
        ];
    }

    /**
     * Selaraskan ringkasan dinamis ketersediaan biaya dan estimasi waktu layanan pada entri layanan-katalog
     * agar mode retrieval dan PromptBuilder memiliki fakta agregat yang identik.
     *
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  Collection<int, VillageService>  $services
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function syncServicesCatalogFeeSummary(array $entries, Collection $services): array
    {
        $total = $services->count();
        $feeHighlights = [];
        $durationHighlights = [];

        foreach ($services as $service) {
            $feeInfo = is_string($service->fee_information) ? trim($service->fee_information) : '';
            $durationInfo = is_string($service->estimated_duration) ? trim($service->estimated_duration) : '';

            if ($feeInfo !== '') {
                $feeHighlights[] = "{$service->title} ({$feeInfo})";
            }

            if ($durationInfo !== '') {
                $durationHighlights[] = "{$service->title} ({$durationInfo})";
            }
        }

        $feeCount = count($feeHighlights);
        $durationCount = count($durationHighlights);

        if ($total === 0) {
            $feeLine = 'Status Biaya Layanan: Belum ada layanan aktif dalam basis data untuk informasi biaya.';
            $durationLine = 'Status Estimasi Waktu: Belum ada layanan aktif dalam basis data untuk estimasi durasi.';
        } else {
            if ($feeCount === 0) {
                $feeLine = "Status Biaya Layanan: Informasi nominal biaya untuk {$total} layanan aktif belum tersedia pada data portal saat ini (jangan menyimpulkan seluruh layanan gratis).";
            } elseif ($feeCount < $total) {
                $missingFee = $total - $feeCount;
                $feeSample = $this->truncateText(implode('; ', array_slice($feeHighlights, 0, 5)), 380);
                $feeSuffix = $feeCount > 5 ? sprintf(' (+%d layanan lainnya)', $feeCount - 5) : '';
                $feeLine = "Status Biaya Layanan: Informasi biaya baru tersedia untuk {$feeCount} dari {$total} layanan aktif ({$missingFee} layanan lainnya belum mencantumkan informasi biaya; jangan menyimpulkan gratis untuk layanan tanpa keterangan biaya). Layanan dengan keterangan biaya: {$feeSample}{$feeSuffix}.";
            } else {
                $feeSample = $this->truncateText(implode('; ', array_slice($feeHighlights, 0, 5)), 380);
                $feeSuffix = $feeCount > 5 ? sprintf(' (+%d layanan lainnya)', $feeCount - 5) : '';
                $feeLine = "Status Biaya Layanan: Seluruh {$total} layanan aktif telah mencantumkan informasi biaya pada detail layanan (/layanan): {$feeSample}{$feeSuffix}.";
            }

            if ($durationCount === 0) {
                $durationLine = "Status Estimasi Waktu: Informasi estimasi waktu penyelesaian untuk {$total} layanan aktif belum tersedia pada data portal saat ini.";
            } elseif ($durationCount < $total) {
                $missingDuration = $total - $durationCount;
                $durationSample = $this->truncateText(implode('; ', array_slice($durationHighlights, 0, 5)), 380);
                $durationSuffix = $durationCount > 5 ? sprintf(' (+%d layanan lainnya)', $durationCount - 5) : '';
                $durationLine = "Status Estimasi Waktu: Estimasi waktu baru tersedia untuk {$durationCount} dari {$total} layanan aktif ({$missingDuration} layanan lainnya belum mencantumkan estimasi). Layanan dengan estimasi waktu: {$durationSample}{$durationSuffix}.";
            } else {
                $durationSample = $this->truncateText(implode('; ', array_slice($durationHighlights, 0, 5)), 380);
                $durationSuffix = $durationCount > 5 ? sprintf(' (+%d layanan lainnya)', $durationCount - 5) : '';
                $durationLine = "Status Estimasi Waktu: Seluruh {$total} layanan aktif telah mencantumkan estimasi waktu penyelesaian (/layanan): {$durationSample}{$durationSuffix}.";
            }
        }

        foreach ($entries as $idx => $entry) {
            if ($entry['id'] !== 'layanan-katalog') {
                continue;
            }

            $baseContent = is_string($entry['content']) ? trim($entry['content']) : '';
            $lines = array_values(array_filter([$baseContent, $feeLine, $durationLine], static fn (string $line): bool => $line !== ''));
            $entries[$idx]['content'] = $this->truncateText(
                implode("\n", $lines),
                self::MAX_INDEX_CONTENT_CHARS,
                preserveNewlines: true,
            );

            break;
        }

        return $entries;
    }

    /**
     * Selaraskan ringkasan dan rincian profil desa terverifikasi secara dinamis di memori
     * tanpa menulis ulang data dinamis ke tabel village_knowledges dan tanpa kontradiksi statis.
     *
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $profileSnapshot
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function syncProfileSummary(array $entries, array $profileSnapshot): array
    {
        $profile = $profileSnapshot['profile'];

        if (! $profileSnapshot['profile_available'] || $profile === null || ! $profile->is_verified) {
            return $entries;
        }

        $parts = array_filter([
            $profile->village_name,
            $profile->district_name ? "Kecamatan {$profile->district_name}" : null,
            $profile->regency_name,
            $profile->province_name,
            $profile->region_code ? "Kode Desa {$profile->region_code}" : null,
            $profile->postal_code ? "Kode Pos {$profile->postal_code}" : null,
            $profile->office_address ? "Alamat: {$profile->office_address}" : null,
            $profile->official_phone ? "Telepon: {$profile->official_phone}" : null,
            $profile->official_email ? "Email: {$profile->official_email}" : null,
            $profile->official_instagram ? "Instagram: {$profile->official_instagram}" : null,
            $profile->map_latitude !== null && $profile->map_longitude !== null
                ? "Koordinat: {$profile->map_latitude}, {$profile->map_longitude}"
                : null,
            $profile->area_size ? "Luas Wilayah: {$profile->area_size}" : null,
            $profile->population_summary ? "Penduduk: {$profile->population_summary}" : null,
            $profile->territory_divisions ? "Pembagian Wilayah: {$profile->territory_divisions}" : null,
            $profile->service_hours ? "Jam Layanan: {$profile->service_hours}" : null,
        ]);

        if ($parts === []) {
            return $entries;
        }

        $profileFactContent = 'Identitas & Kontak Terverifikasi: '.implode(' | ', $parts).'.';

        foreach ($entries as $idx => $entry) {
            if ($entry['id'] !== 'profil-desa') {
                continue;
            }

            $entries[$idx]['keywords'] = array_values(array_diff(
                $entry['keywords'],
                ['perangkat desa', 'kepala desa'],
            ));
            $entries[$idx]['summary'] = $this->buildSynchronizedProfileSummary(
                $entry['summary'],
                $profile,
                $profileSnapshot,
            );
            $entries[$idx]['content'] = trim(($entry['content'] ? $entry['content']."\n" : '').$profileFactContent);

            return $entries;
        }

        return $entries;
    }

    /**
     * Sinkronkan entri agregat dan individual perangkat Pemerintah Desa yang layak publik ke PepeBot.
     *
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $snapshot
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function syncOfficialKnowledgeEntries(array $entries, array $snapshot): array
    {
        $hasPortalContext = $snapshot['profile'] !== null
            || collect($entries)->contains(static fn (array $entry): bool => $entry['id'] === 'profil-desa');

        if ($snapshot['officials_available'] && $snapshot['officials'] === [] && ! $hasPortalContext) {
            return $entries;
        }

        $indexEntry = $this->buildOfficialsIndexEntry($snapshot);
        $entries = $this->upsertKnowledgeEntry($entries, $indexEntry);

        if ($snapshot['officials_available'] && $snapshot['officials'] !== []) {
            foreach ($snapshot['officials'] as $official) {
                $entries[] = $this->mapOfficialKnowledgeItem($official);
            }
        }

        return $entries;
    }

    /**
     * Sinkronkan entri agregat serta individual Potensi Aktif dan Arsip Historis yang layak ke PepeBot.
     *
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $snapshot
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function syncPotentialKnowledgeEntries(array $entries, array $snapshot): array
    {
        $hasPortalContext = $snapshot['profile'] !== null
            || collect($entries)->contains(static fn (array $entry): bool => $entry['id'] === 'profil-desa');

        if (
            $snapshot['potentials_available']
            && $snapshot['active_potentials'] === []
            && $snapshot['historical_potentials'] === []
            && ! $hasPortalContext
        ) {
            return $entries;
        }

        $activeIndex = $this->buildActivePotentialsIndexEntry($snapshot);
        $entries = $this->upsertKnowledgeEntry($entries, $activeIndex);

        if ($snapshot['potentials_available']) {
            foreach ($snapshot['active_potentials'] as $activeItem) {
                $entries[] = $this->mapActivePotentialKnowledgeItem($activeItem);
            }

            if ($snapshot['historical_potentials'] !== []) {
                $entries = $this->upsertKnowledgeEntry(
                    $entries,
                    $this->buildHistoricalPotentialsIndexEntry($snapshot['historical_potentials']),
                );

                foreach ($snapshot['historical_potentials'] as $historicalItem) {
                    $entries[] = $this->mapHistoricalPotentialKnowledgeItem($historicalItem);
                }
            }
        }

        return $entries;
    }

    /**
     * Sinkronkan ringkasan indeks katalog UMKM dan entri individual terverifikasi ke pengetahuan PepeBot.
     * Catatan verifikasi: apabila query publik UMKM berhasil dan menghasilkan >= 1 UMKM layak tayang,
     * entri indeks `umkm-katalog` ditandai `is_verified = true` sebagai ringkasan sistem yang dihitung
     * langsung dari query `Umkm::publiclyVisible()`, bukan sebagai penyamaran entri kandidat/belum terverifikasi.
     *
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  array{
     *     available: bool,
     *     total: int,
     *     category_counts: array<string, int>,
     *     items: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         category: string,
     *         short_description: string|null,
     *         description: string|null,
     *         address: string|null,
     *         google_maps_url: string|null,
     *         public_contact: string|null,
     *         is_contact_public: bool,
     *     }>,
     * }  $snapshot
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function syncUmkmKnowledgeEntries(array $entries, array $snapshot): array
    {
        $hasExistingCatalogIndex = false;

        foreach ($entries as $entry) {
            if ($entry['id'] === 'umkm-katalog') {
                $hasExistingCatalogIndex = true;
                break;
            }
        }

        $dynamicIndex = $this->buildUmkmIndexEntry($snapshot);

        if ($hasExistingCatalogIndex) {
            foreach ($entries as $idx => $entry) {
                if ($entry['id'] === 'umkm-katalog') {
                    $entries[$idx] = $dynamicIndex;
                    break;
                }
            }
        } elseif (! $snapshot['available'] || $snapshot['items'] !== []) {
            $entries[] = $dynamicIndex;
        }

        if ($snapshot['available'] && $snapshot['items'] !== []) {
            foreach ($snapshot['items'] as $item) {
                $entries[] = $this->mapPublicUmkmItem($item);
            }
        }

        return $entries;
    }

    /**
     * @param  array{
     *     available: bool,
     *     total: int,
     *     category_counts: array<string, int>,
     *     items: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         category: string,
     *         short_description: string|null,
     *         description: string|null,
     *         address: string|null,
     *         google_maps_url: string|null,
     *         public_contact: string|null,
     *         is_contact_public: bool,
     *     }>,
     * }  $snapshot
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function buildUmkmIndexEntry(array $snapshot): array
    {
        $baseKeywords = [
            'umkm',
            'katalog',
            'katalog umkm',
            'daftar umkm',
            'kategori umkm',
            'produk lokal',
            'usaha warga',
            'usaha makanan',
            ...array_map(static fn (string $category): string => mb_strtolower($category), Umkm::CATEGORIES),
        ];

        if (! $snapshot['available']) {
            return [
                'id' => 'umkm-katalog',
                'title' => 'Katalog UMKM Desa Pepe',
                'category' => 'Katalog UMKM',
                'url' => '/umkm',
                'keywords' => $this->sanitizeKeywords($baseKeywords),
                'summary' => 'Sumber informasi Katalog UMKM Desa Pepe sedang tidak tersedia saat ini karena gangguan pembacaan data. Silakan akses halaman /umkm atau coba kembali beberapa saat lagi.',
                'content' => null,
                'is_verified' => false,
            ];
        }

        if ($snapshot['total'] === 0 || $snapshot['items'] === []) {
            return [
                'id' => 'umkm-katalog',
                'title' => 'Katalog UMKM Desa Pepe',
                'category' => 'Katalog UMKM',
                'url' => '/umkm',
                'keywords' => $this->sanitizeKeywords($baseKeywords),
                'summary' => 'Saat ini belum ada data pelaku usaha UMKM terverifikasi resmi yang ditampilkan pada Katalog UMKM Desa Pepe (/umkm). Informasi usaha warga akan ditayangkan setelah proses pendataan dan verifikasi oleh Pemerintah Desa Pepe selesai.',
                'content' => 'Sumber indeks: hasil query langsung katalog publik UMKM Desa Pepe (0 usaha memenuhi kriteria terverifikasi resmi, aktif, dan terkonfirmasi berada di wilayah Desa Pepe).',
                'is_verified' => false,
            ];
        }

        $categorySummaryParts = [];

        foreach (Umkm::CATEGORIES as $category) {
            $count = (int) ($snapshot['category_counts'][$category] ?? 0);
            $categorySummaryParts[] = "{$category}: {$count}";
        }

        $total = $snapshot['total'];
        $nameHighlights = array_slice(
            array_map(static fn (array $item): string => $item['name'], $snapshot['items']),
            0,
            6,
        );
        $namesText = implode(', ', $nameHighlights);

        if ($total > count($nameHighlights)) {
            $namesText .= sprintf(' (+%d lainnya)', $total - count($nameHighlights));
        }

        $summary = sprintf(
            'Terdapat %d UMKM terverifikasi resmi di Desa Pepe pada Katalog UMKM (/umkm). Rincian per 7 kategori resmi: %s. Usaha yang tersedia antara lain: %s. Detail usaha dapat dibuka pada halaman /umkm.',
            $total,
            implode('; ', $categorySummaryParts),
            $namesText,
        );

        $contentLines = [
            'Ringkasan sistem ini dihitung langsung dari query publik UMKM terverifikasi resmi, aktif, dan berlokasi di Desa Pepe.',
            'Daftar UMKM Terverifikasi:',
        ];

        $currentLength = mb_strlen(implode("\n", $contentLines));

        foreach ($snapshot['items'] as $index => $item) {
            $line = "- {$item['name']} ({$item['category']}) -> /umkm/{$item['slug']}";
            $nextLength = $currentLength + 1 + mb_strlen($line);

            if ($nextLength > self::MAX_INDEX_CONTENT_CHARS - 60) {
                $remaining = $total - $index;
                $contentLines[] = "... dan {$remaining} UMKM terverifikasi lainnya di /umkm.";
                break;
            }

            $contentLines[] = $line;
            $currentLength = $nextLength;
        }

        return [
            'id' => 'umkm-katalog',
            'title' => 'Katalog UMKM Desa Pepe',
            'category' => 'Katalog UMKM',
            'url' => '/umkm',
            'keywords' => $this->sanitizeKeywords($baseKeywords),
            'summary' => $summary,
            'content' => implode("\n", $contentLines),
            'is_verified' => true,
        ];
    }

    /**
     * Petakan satu payload UMKM publik (hasil serializer aman) menjadi entri individual PepeBot.
     *
     * @param  array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     category: string,
     *     short_description: string|null,
     *     description: string|null,
     *     address: string|null,
     *     google_maps_url: string|null,
     *     public_contact: string|null,
     *     is_contact_public: bool,
     * }  $item
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapPublicUmkmItem(array $item): array
    {
        $detailUrl = '/umkm/'.$item['slug'];
        $shortDesc = is_string($item['short_description']) && trim($item['short_description']) !== ''
            ? trim($item['short_description'])
            : null;
        $address = is_string($item['address']) && trim($item['address']) !== ''
            ? trim($item['address'])
            : 'Wilayah Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo';
        $publicContact = $item['is_contact_public'] && is_string($item['public_contact']) && trim($item['public_contact']) !== ''
            ? trim($item['public_contact'])
            : null;

        $summaryParts = [
            "{$item['name']} (Kategori: {$item['category']})",
            $shortDesc,
            "Alamat: {$address}",
            $publicContact !== null
                ? "Kontak publik: {$publicContact}"
                : 'Kontak pelaku usaha tidak dipublikasikan secara publik',
            "Halaman detail: {$detailUrl}",
        ];

        $contentLines = [];

        if (is_string($item['description']) && trim($item['description']) !== '') {
            $contentLines[] = 'Deskripsi Usaha: '.trim($item['description']);
        }

        if (is_string($item['google_maps_url']) && trim($item['google_maps_url']) !== '') {
            $contentLines[] = 'Tautan Peta (Google Maps): '.trim($item['google_maps_url']);
        }

        $contentLines[] = 'Catatan: Harga, stok, serta jam operasional tidak tersedia dalam konteks kecuali tertulis secara eksplisit pada deskripsi.';

        $keywords = [
            'umkm',
            mb_strtolower($item['name']),
            str_replace('-', ' ', $item['slug']),
            mb_strtolower($item['category']),
            'umkm desa pepe',
        ];

        return [
            'id' => 'umkm:'.$item['slug'],
            'title' => $item['name'],
            'category' => 'UMKM - '.$item['category'],
            'url' => $detailUrl,
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => implode('. ', array_values(array_filter($summaryParts))).'.',
            'content' => implode("\n", $contentLines),
            'is_verified' => true,
        ];
    }

    /**
     * Selaraskan kalimat status ketersediaan pada entri profil-desa secara dinamis di memori
     * agar tidak bertentangan dengan data pejabat/potensi terverifikasi yang ada.
     *
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $snapshot
     */
    protected function buildSynchronizedProfileSummary(
        string $currentSummary,
        VillageProfile $profile,
        array $snapshot,
    ): string {
        $trimmedSummary = trim($currentSummary);
        $hasSeededPendingClause = str_contains($trimmedSummary, self::SEEDED_PENDING_PROFILE_CLAUSE);
        $baseSummary = $hasSeededPendingClause
            ? trim(str_replace(self::SEEDED_PENDING_PROFILE_CLAUSE, '', $trimmedSummary))
            : $trimmedSummary;

        $pendingSections = [];

        if (! is_array($profile->history_paragraphs) || $profile->history_paragraphs === []) {
            $pendingSections[] = 'sejarah desa';
        }

        if ((! is_string($profile->vision_text) || trim($profile->vision_text) === '')
            && (! is_array($profile->missions) || $profile->missions === [])) {
            $pendingSections[] = 'visi dan misi';
        }

        if (! is_string($profile->population_summary) || trim($profile->population_summary) === '') {
            $pendingSections[] = 'jumlah penduduk';
        }

        if (! is_string($profile->area_size) || trim($profile->area_size) === '') {
            $pendingSections[] = 'luas wilayah';
        }

        if (! is_array($profile->public_facilities) || $profile->public_facilities === []) {
            $pendingSections[] = 'fasilitas umum';
        }

        if (! is_string($profile->service_hours) || trim($profile->service_hours) === '') {
            $pendingSections[] = 'jam operasional';
        }

        $dynamicNotes = [];

        if ($snapshot['officials_available']) {
            $dynamicNotes[] = $snapshot['officials'] !== []
                ? sprintf('%d perangkat desa terverifikasi tersedia (/profil-desa#pemerintah-desa)', count($snapshot['officials']))
                : 'nama perangkat desa masih menunggu verifikasi resmi';
        } else {
            $dynamicNotes[] = 'sumber data perangkat desa sedang tidak tersedia';
        }

        if ($snapshot['potentials_available']) {
            $dynamicNotes[] = $snapshot['active_potentials'] !== []
                ? sprintf('%d potensi aktif terverifikasi tersedia (/profil-desa#potensi-desa)', count($snapshot['active_potentials']))
                : 'potensi aktif desa masih menunggu verifikasi resmi';
        } else {
            $dynamicNotes[] = 'sumber data potensi desa sedang tidak tersedia';
        }

        $clauses = [];

        if ($hasSeededPendingClause && $pendingSections !== []) {
            $clauses[] = 'Data '.implode(', ', $pendingSections).' masih menunggu verifikasi resmi Pemerintah Desa Pepe';
        }

        $clauses[] = 'Status dinamis terkini: '.implode('; ', $dynamicNotes);

        $suffix = implode('. ', $clauses).'.';

        return $baseSummary !== '' ? $baseSummary.' '.$suffix : $suffix;
    }

    /**
     * @param  list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>  $entries
     * @param  array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }  $targetEntry
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function upsertKnowledgeEntry(array $entries, array $targetEntry): array
    {
        foreach ($entries as $idx => $entry) {
            if ($entry['id'] === $targetEntry['id']) {
                $entries[$idx] = $targetEntry;

                return $entries;
            }
        }

        $entries[] = $targetEntry;

        return $entries;
    }

    /**
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $snapshot
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function buildOfficialsIndexEntry(array $snapshot): array
    {
        $keywords = [
            'perangkat desa',
            'pemerintah desa',
            'struktur pemerintahan',
            'pejabat desa',
            'nama pejabat',
            'kepala desa',
            'sekretaris desa',
            'kaur',
            'kasi',
            'kepala dusun',
        ];

        if (! $snapshot['officials_available']) {
            return [
                'id' => 'perangkat-desa',
                'title' => 'Pemerintah & Perangkat Desa Pepe',
                'category' => 'Pemerintah Desa',
                'url' => '/profil-desa#pemerintah-desa',
                'keywords' => $this->sanitizeKeywords($keywords),
                'summary' => 'Sumber informasi perangkat Pemerintah Desa Pepe sedang tidak tersedia saat ini karena gangguan pembacaan data. Silakan periksa halaman /profil-desa atau coba kembali beberapa saat lagi.',
                'content' => null,
                'is_verified' => false,
            ];
        }

        $officials = $snapshot['officials'];

        if ($officials === []) {
            return [
                'id' => 'perangkat-desa',
                'title' => 'Pemerintah & Perangkat Desa Pepe',
                'category' => 'Pemerintah Desa',
                'url' => '/profil-desa#pemerintah-desa',
                'keywords' => $this->sanitizeKeywords($keywords),
                'summary' => 'Informasi nama pejabat dan perangkat Pemerintah Desa Pepe yang aktif serta terverifikasi resmi belum tersedia saat ini. PepePort hanya menampilkan pejabat setelah nama diisi dan diverifikasi resmi oleh admin desa.',
                'content' => 'Sumber indeks: hasil query langsung perangkat desa aktif terverifikasi bernama valid (0 perangkat memenuhi syarat saat ini).',
                'is_verified' => false,
            ];
        }

        $total = count($officials);
        $highlights = array_slice(
            array_map(static fn (array $item): string => "{$item['role_title']}: {$item['name']}", $officials),
            0,
            6,
        );
        $highlightText = implode('; ', $highlights);

        if ($total > count($highlights)) {
            $highlightText .= sprintf(' (+%d lainnya)', $total - count($highlights));
        }

        $itemLines = [];

        foreach ($officials as $item) {
            $categoryLabel = $this->officialCategoryLabel($item['category']);
            $scopeNote = $item['scope'] !== null ? " — Tugas: {$item['scope']}" : '';
            $itemLines[] = "- {$item['role_title']}: {$item['name']} ({$categoryLabel}){$scopeNote}";
        }

        $content = $this->joinBoundedContentLines(
            ['Ringkasan resmi perangkat desa aktif terverifikasi dan memiliki nama valid:', 'Daftar Perangkat Desa:'],
            $itemLines,
            '... dan %d perangkat terverifikasi lainnya di /profil-desa#pemerintah-desa.',
        );

        return [
            'id' => 'perangkat-desa',
            'title' => 'Pemerintah & Perangkat Desa Pepe',
            'category' => 'Pemerintah Desa',
            'url' => '/profil-desa#pemerintah-desa',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => sprintf(
                'Terdapat %d perangkat Pemerintah Desa Pepe yang aktif dan terverifikasi resmi pada /profil-desa#pemerintah-desa, yaitu: %s.',
                $total,
                $highlightText,
            ),
            'content' => $content,
            'is_verified' => true,
        ];
    }

    /**
     * @param  KnowledgeOfficialItem  $official
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapOfficialKnowledgeItem(array $official): array
    {
        $categoryLabel = $this->officialCategoryLabel($official['category']);
        $baseSummary = "{$official['role_title']} Desa Pepe yang aktif dan terverifikasi resmi dijabat oleh {$official['name']} ({$categoryLabel}).";
        $summary = $baseSummary;

        if ($official['scope'] !== null) {
            $cleanScope = $this->normalizeSingleLine($official['scope']);
            $remaining = self::MAX_INDIVIDUAL_SUMMARY_CHARS - mb_strlen($baseSummary.' Tugas pokok: ');

            if ($cleanScope !== '' && $remaining >= 20) {
                $summary .= ' Tugas pokok: '.$this->truncateText($cleanScope, $remaining);
            }
        }

        $summary = $this->truncateText($summary, self::MAX_INDIVIDUAL_SUMMARY_CHARS);

        $contentBase = "Jabatan: {$official['role_title']} | Nama Pejabat: {$official['name']} | Unsur: {$categoryLabel}";
        $content = $official['scope'] !== null
            ? $this->truncateText($contentBase.' | Tugas: '.$this->normalizeSingleLine($official['scope']), self::MAX_INDIVIDUAL_CONTENT_CHARS)
            : $this->truncateText($contentBase, self::MAX_INDIVIDUAL_CONTENT_CHARS);

        $keywords = [
            'perangkat desa',
            'pemerintah desa',
            'pejabat desa',
            mb_strtolower($official['role_title']),
            mb_strtolower($official['name']),
        ];

        return [
            'id' => 'perangkat:'.$official['id'],
            'title' => "{$official['role_title']} — {$official['name']}",
            'category' => 'Pemerintah Desa',
            'url' => '/profil-desa#pemerintah-desa',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => $summary,
            'content' => $content !== '' ? $content : null,
            'is_verified' => true,
        ];
    }

    /**
     * @param  array{
     *     profile_available: bool,
     *     profile: VillageProfile|null,
     *     officials_available: bool,
     *     officials: list<KnowledgeOfficialItem>,
     *     potentials_available: bool,
     *     active_potentials: list<KnowledgePotentialItem>,
     *     historical_potentials: list<KnowledgePotentialItem>,
     * }  $snapshot
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function buildActivePotentialsIndexEntry(array $snapshot): array
    {
        $keywords = [
            'potensi',
            'potensi desa',
            'potensi aktif',
            'potensi unggulan',
            'potensi saat ini',
            'potensi terkini',
            'sumber daya desa',
            'komoditas desa',
        ];

        if (! $snapshot['potentials_available']) {
            return [
                'id' => 'potensi-desa',
                'title' => 'Potensi Aktif Desa Pepe',
                'category' => 'Potensi Desa',
                'url' => '/profil-desa#potensi-desa',
                'keywords' => $this->sanitizeKeywords($keywords),
                'summary' => 'Sumber informasi potensi Desa Pepe sedang tidak tersedia saat ini karena gangguan pembacaan data. Silakan akses halaman /profil-desa atau coba kembali beberapa saat lagi.',
                'content' => null,
                'is_verified' => false,
            ];
        }

        $active = $snapshot['active_potentials'];
        $historicalCount = count($snapshot['historical_potentials']);

        if ($active === []) {
            $historicalNote = $historicalCount > 0
                ? sprintf(' Terdapat %d catatan arsip data historis terpisah yang tidak dapat disimpulkan sebagai kondisi aktif saat ini.', $historicalCount)
                : '';

            return [
                'id' => 'potensi-desa',
                'title' => 'Potensi Aktif Desa Pepe',
                'category' => 'Potensi Desa',
                'url' => '/profil-desa#potensi-desa',
                'keywords' => $this->sanitizeKeywords($keywords),
                'summary' => 'Saat ini belum ada data potensi aktif Desa Pepe yang terkonfirmasi dan terverifikasi resmi (/profil-desa#potensi-desa).'.$historicalNote,
                'content' => 'Sumber indeks: query potensi aktif terkonfirmasi dan bersumber resmi (0 potensi aktif memenuhi syarat saat ini).',
                'is_verified' => false,
            ];
        }

        $total = count($active);
        $highlights = array_slice(
            array_map(static fn (array $item): string => "{$item['title']} (Data {$item['data_year']})", $active),
            0,
            6,
        );
        $highlightText = implode('; ', $highlights);

        if ($total > count($highlights)) {
            $highlightText .= sprintf(' (+%d lainnya)', $total - count($highlights));
        }

        $itemLines = [];

        foreach ($active as $item) {
            $itemLines[] = "- {$item['title']} ({$item['tag']}, Data {$item['data_year']}, Sumber {$item['source_type_label']}: {$item['source_name']})";
        }

        $content = $this->joinBoundedContentLines(
            ['Ringkasan potensi Desa Pepe berstatus Aktif Terkonfirmasi dengan tahun data serta sumber resmi:', 'Daftar Potensi Aktif:'],
            $itemLines,
            '... dan %d potensi aktif terverifikasi lainnya di /profil-desa#potensi-desa.',
        );

        return [
            'id' => 'potensi-desa',
            'title' => 'Potensi Aktif Desa Pepe',
            'category' => 'Potensi Desa',
            'url' => '/profil-desa#potensi-desa',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => sprintf(
                'Terdapat %d potensi aktif Desa Pepe yang terkonfirmasi dan terverifikasi resmi (/profil-desa#potensi-desa), yaitu: %s.',
                $total,
                $highlightText,
            ),
            'content' => $content,
            'is_verified' => true,
        ];
    }

    /**
     * @param  KnowledgePotentialItem  $item
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapActivePotentialKnowledgeItem(array $item): array
    {
        $header = sprintf(
            '%s (%s, Status: Aktif Terkonfirmasi, Data Tahun %d)',
            $item['title'],
            $item['tag'],
            $item['data_year'],
        );
        $sourceSuffix = sprintf('Sumber (%s): %s.', $item['source_type_label'], $item['source_name']);
        $cleanDescription = rtrim($this->normalizeSingleLine($item['description']), '.');
        $availableForDescription = self::MAX_INDIVIDUAL_SUMMARY_CHARS - mb_strlen($header.': . '.$sourceSuffix);

        if ($cleanDescription !== '' && $availableForDescription >= 20) {
            $excerpt = $this->truncateText($cleanDescription, $availableForDescription);
            $summary = "{$header}: ".rtrim($excerpt, '.').'. '.$sourceSuffix;
        } else {
            $summary = $this->truncateText("{$header}. {$sourceSuffix}", self::MAX_INDIVIDUAL_SUMMARY_CHARS);
        }

        $contentLines = [
            "Kategori Potensi: {$item['tag']}",
            'Status Aktivitas: Aktif Terkonfirmasi',
            "Tahun Data: {$item['data_year']}",
            "Sumber ({$item['source_type_label']}): {$item['source_name']}",
        ];

        if ($item['publication_year'] !== null) {
            $contentLines[] = "Tahun Publikasi: {$item['publication_year']}";
        }

        if ($item['source_url'] !== null) {
            $contentLines[] = "Tautan Sumber: {$item['source_url']}";
        }

        if ($cleanDescription !== '') {
            $contentLines[] = "Deskripsi: {$cleanDescription}";
        }

        $keywords = [
            'potensi',
            'potensi desa',
            'potensi aktif',
            mb_strtolower($item['title']),
            mb_strtolower($item['tag']),
        ];

        return [
            'id' => 'potensi:'.$item['id'],
            'title' => $item['title'],
            'category' => 'Potensi Desa - '.$item['tag'],
            'url' => '/profil-desa#potensi-desa',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => $this->truncateText($summary, self::MAX_INDIVIDUAL_SUMMARY_CHARS),
            'content' => $this->truncateText(implode("\n", $contentLines), self::MAX_INDIVIDUAL_CONTENT_CHARS, preserveNewlines: true),
            'is_verified' => true,
        ];
    }

    /**
     * @param  list<KnowledgePotentialItem>  $historicalItems
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function buildHistoricalPotentialsIndexEntry(array $historicalItems): array
    {
        $total = count($historicalItems);
        $highlights = array_slice(
            array_map(static fn (array $item): string => "{$item['title']} (Data Historis {$item['data_year']}, Sumber: {$item['source_name']})", $historicalItems),
            0,
            5,
        );

        $itemLines = [];

        foreach ($historicalItems as $item) {
            $itemLines[] = "- [Data Historis Tahun {$item['data_year']}] {$item['title']} ({$item['tag']}) — Sumber ({$item['source_type_label']}): {$item['source_name']}";
        }

        $content = $this->joinBoundedContentLines(
            [
                'PENTING: Daftar di bawah ini adalah Data Historis terverifikasi sesuai tahun dan sumber resminya, BUKAN kondisi desa yang dijamin masih aktif saat ini.',
                'Arsip Data Historis:',
            ],
            $itemLines,
            '... dan %d arsip historis lainnya di /profil-desa#potensi-historis.',
        );

        return [
            'id' => 'potensi-historis',
            'title' => 'Arsip Data Historis Potensi Desa Pepe',
            'category' => 'Data Historis Potensi Desa',
            'url' => '/profil-desa#potensi-historis',
            'keywords' => $this->sanitizeKeywords([
                'data historis',
                'arsip historis',
                'sejarah potensi',
                'riwayat potensi',
                'program terdahulu',
                'arsip potensi',
                'data lama',
                'kondisi lama',
            ]),
            'summary' => sprintf(
                'Terdapat %d arsip Data Historis potensi Desa Pepe terverifikasi (/profil-desa#potensi-historis): %s. Catatan: seluruh entri ini bersifat historis dan tidak dapat disimpulkan masih aktif saat ini.',
                $total,
                implode('; ', $highlights),
            ),
            'content' => $content,
            'is_verified' => true,
        ];
    }

    /**
     * @param  KnowledgePotentialItem  $item
     * @return array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }
     */
    protected function mapHistoricalPotentialKnowledgeItem(array $item): array
    {
        $header = sprintf(
            '[Data Historis - Tahun %d] %s (%s)',
            $item['data_year'],
            $item['title'],
            $item['tag'],
        );
        $footer = sprintf(
            'Sumber (%s): %s. Catatan: ini merupakan data historis tahun %d dan bukan jaminan kegiatan masih berjalan saat ini.',
            $item['source_type_label'],
            $item['source_name'],
            $item['data_year'],
        );
        $cleanDescription = rtrim($this->normalizeSingleLine($item['description']), '.');
        $availableForDescription = self::MAX_INDIVIDUAL_SUMMARY_CHARS - mb_strlen($header.': . '.$footer);

        if ($cleanDescription !== '' && $availableForDescription >= 20) {
            $excerpt = $this->truncateText($cleanDescription, $availableForDescription);
            $summary = "{$header}: ".rtrim($excerpt, '.').'. '.$footer;
        } else {
            $summary = $this->truncateText("{$header}. {$footer}", self::MAX_INDIVIDUAL_SUMMARY_CHARS);
        }

        $contentLines = [
            'Status: Data Historis Terverifikasi (bukan kondisi aktif saat ini)',
            "Kategori: {$item['tag']}",
            "Tahun Data: {$item['data_year']}",
            "Sumber ({$item['source_type_label']}): {$item['source_name']}",
        ];

        if ($item['publication_year'] !== null) {
            $contentLines[] = "Tahun Publikasi: {$item['publication_year']}";
        }

        if ($item['source_url'] !== null) {
            $contentLines[] = "Tautan Sumber: {$item['source_url']}";
        }

        if ($cleanDescription !== '') {
            $contentLines[] = "Deskripsi Historis: {$cleanDescription}";
        }

        $keywords = [
            'data historis',
            'sejarah potensi',
            'riwayat',
            'tahun '.$item['data_year'],
            mb_strtolower($item['title']),
            mb_strtolower($item['tag']),
        ];

        return [
            'id' => 'potensi-historis:'.$item['id'],
            'title' => "[Data Historis {$item['data_year']}] {$item['title']}",
            'category' => 'Data Historis Potensi Desa',
            'url' => '/profil-desa#potensi-historis',
            'keywords' => $this->sanitizeKeywords($keywords),
            'summary' => $summary,
            'content' => $this->truncateText(implode("\n", $contentLines), self::MAX_INDIVIDUAL_CONTENT_CHARS, preserveNewlines: true),
            'is_verified' => true,
        ];
    }

    protected function normalizeSingleLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    protected function truncateText(string $text, int $maxLength, bool $preserveNewlines = false): string
    {
        $normalized = $preserveNewlines ? trim($text) : $this->normalizeSingleLine($text);

        if ($normalized === '' || mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return rtrim(mb_substr($normalized, 0, max(1, $maxLength - 3))).'...';
    }

    /**
     * @param  list<string>  $headerLines
     * @param  list<string>  $itemLines
     */
    protected function joinBoundedContentLines(array $headerLines, array $itemLines, string $overflowTemplate): string
    {
        $lines = $headerLines;
        $currentLength = mb_strlen(implode("\n", $lines));
        $total = count($itemLines);

        foreach ($itemLines as $index => $line) {
            $nextLength = $currentLength + 1 + mb_strlen($line);

            if ($nextLength > self::MAX_INDEX_CONTENT_CHARS - 60) {
                $lines[] = sprintf($overflowTemplate, $total - $index);
                break;
            }

            $lines[] = $line;
            $currentLength = $nextLength;
        }

        return implode("\n", $lines);
    }

    protected function officialCategoryLabel(string $category): string
    {
        return match ($category) {
            VillageOfficial::CATEGORY_LEADERSHIP => 'Unsur Pimpinan',
            VillageOfficial::CATEGORY_SECRETARIAT => 'Unsur Sekretariat',
            default => 'Perangkat Pelaksana',
        };
    }

    /**
     * @return list<string>
     */
    protected function sanitizeKeywords(mixed $keywords): array
    {
        if (! is_array($keywords)) {
            return [];
        }

        $sanitized = [];

        foreach ($keywords as $keyword) {
            if (! is_string($keyword)) {
                continue;
            }

            $trimmed = trim($keyword);

            if ($trimmed === '') {
                continue;
            }

            $sanitized[] = $trimmed;
        }

        return array_values(array_unique($sanitized));
    }

    /**
     * Validasi dan normalisasi isi cache sebelum dikembalikan.
     *
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>|null
     */
    protected function normalizeCachedEntries(mixed $cached): ?array
    {
        if (! is_array($cached)) {
            return null;
        }

        $entries = [];

        foreach ($cached as $item) {
            if (! is_array($item)) {
                return null;
            }

            $id = $item['id'] ?? null;
            $title = $item['title'] ?? null;
            $category = $item['category'] ?? null;
            $url = $item['url'] ?? '';
            $summary = $item['summary'] ?? null;
            $content = $item['content'] ?? null;
            $isVerified = $item['is_verified'] ?? null;

            if (
                ! is_string($id)
                || ! is_string($title)
                || ! is_string($category)
                || ! is_string($url)
                || ! is_string($summary)
                || ! is_bool($isVerified)
                || ($content !== null && ! is_string($content))
            ) {
                return null;
            }

            $entries[] = [
                'id' => $id,
                'title' => $title,
                'category' => $category,
                'url' => $url,
                'keywords' => $this->sanitizeKeywords($item['keywords'] ?? []),
                'summary' => $summary,
                'content' => $content !== null && trim($content) !== '' ? $content : null,
                'is_verified' => $isVerified,
            ];
        }

        return $entries;
    }

    /**
     * Basis pengetahuan statis darurat apabila tabel atau koneksi database gagal diakses.
     *
     * @return list<array{
     *     id: string,
     *     title: string,
     *     category: string,
     *     url: string,
     *     keywords: list<string>,
     *     summary: string,
     *     content: string|null,
     *     is_verified: bool,
     * }>
     */
    protected function defaultEntries(): array
    {
        return [
            [
                'id' => 'profil-desa',
                'title' => 'Profil Resmi Desa Pepe',
                'category' => 'Profil Desa',
                'url' => '/profil-desa',
                'keywords' => ['profil', 'profil desa', 'alamat', 'kontak', 'telepon', 'email', 'instagram'],
                'summary' => 'Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo, Jawa Timur (Kode Desa 3515172002, Kode Pos 61253). Kantor Desa: Jalan H. Soelaiman No. 1, Telepon: 085179704781, Email: pepe@sidoarjokab.go.id, Instagram: https://www.instagram.com/pemdes_pepe. Data sejarah, visi-misi, perangkat desa, demografi, dan jam layanan menunggu verifikasi resmi.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'id' => 'layanan-katalog',
                'title' => 'Katalog Layanan Administrasi Desa & Adminduk (PLAVON)',
                'category' => 'Layanan Desa',
                'url' => '/layanan',
                'keywords' => ['layanan', 'pelayanan', 'surat', 'plavon', 'adminduk', 'kk', 'ktp', 'akta', 'kia', 'sktm', 'domisili', 'dtsen', 'kis'],
                'summary' => 'Layanan Administrasi Desa (9 layanan: Domisili Usaha, Domisili Tempat Tinggal, SKTM, Belum Menikah, Beda Nama, Penghasilan, Kematian, Pembaharuan Desil DTSEN via Cek Bansos, KIS BPJS PBPU Pemda) diurus di Kantor Desa Pepe. Layanan Adminduk (7 kelompok: KK, Pindah Keluar, Pindah Masuk, Akta Kelahiran [F1.01 di Balai Desa jika anak belum masuk KK], KTP, Akta Kematian, KIA) diajukan mandiri via PLAVON Sidoarjo (https://plavon.sidoarjokab.go.id/) dengan foto dokumen asli. PepePort tidak menerima unggahan atau pengajuan dokumen.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'id' => 'kegiatan-indeks',
                'title' => 'Kegiatan dan Agenda Desa',
                'category' => 'Kegiatan Desa',
                'url' => '/kegiatan',
                'keywords' => ['kegiatan', 'agenda', 'jadwal acara'],
                'summary' => 'Agenda resmi dan dokumentasi kegiatan Desa Pepe saat ini menunggu publikasi resmi Pemerintah Desa Pepe.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'id' => 'umkm-katalog',
                'title' => 'Katalog UMKM Desa Pepe',
                'category' => 'Katalog UMKM',
                'url' => '/umkm',
                'keywords' => ['umkm', 'produk', 'katalog umkm', 'usaha warga'],
                'summary' => 'Sumber informasi Katalog UMKM Desa Pepe (/umkm) sedang tidak tersedia dari basis data saat ini. Silakan periksa halaman /umkm untuk melihat daftar UMKM terverifikasi resmi terbaru.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'id' => 'berita-indeks',
                'title' => 'Berita & Informasi Desa',
                'category' => 'Berita & Pengumuman',
                'url' => '/berita',
                'keywords' => ['berita', 'pengumuman', 'kabar desa'],
                'summary' => 'Halaman berita saat ini menampilkan artikel contoh sambil menunggu integrasi publikasi resmi Pemerintah Desa Pepe.',
                'content' => null,
                'is_verified' => false,
            ],
        ];
    }
}
