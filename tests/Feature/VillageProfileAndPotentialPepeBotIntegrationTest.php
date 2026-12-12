<?php

namespace Tests\Feature;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Models\User;
use App\Models\VillageKnowledge;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Observers\PublicVillageProfileObserver;
use App\Services\PepeBot\PromptBuilder;
use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicVillageProfileService;
use App\Services\Portal\VillageProfileService;
use Database\Seeders\VillageKnowledgeSeeder;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class VillageProfileAndPotentialPepeBotIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_applies_strict_official_and_potential_eligibility_and_labels_historical_data(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        // Pejabat layak
        $eligibleOfficial = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'H. Abdul Majid',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Pejabat tidak layak (termasuk DB legacy yang dipaksa verified tanpa nama)
        VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Belum Verifikasi',
            'is_verified' => false,
            'is_active' => true,
        ]);
        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => null,
            'role_title' => 'Slot Kosong Null',
            'is_active' => true,
        ]);
        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => '   ',
            'role_title' => 'Slot Kosong Spasi',
            'is_active' => true,
        ]);
        VillageOfficial::factory()->verified($admin)->inactive()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Nonaktif',
        ]);

        // Potensi aktif terkonfirmasi layak
        $activePotential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Sentra Olahan Bandeng',
            'tag' => 'Ekonomi Pesisir',
            'description' => 'Kelompok pengolah bandeng warga yang aktif terkonfirmasi.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Konfirmasi Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Potensi historis terverifikasi dengan tahun + sumber lengkap
        $historicalPotential = VillagePotential::factory()->verified($admin)->historical(2021, 2021)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Budidaya Lele RT 17',
            'tag' => 'Perikanan Air Tawar',
            'description' => 'Program pelatihan masa pandemi di lingkungan RT 17.',
            'source_name' => 'Jurnal Abdi Bhayangkara Vol. 3',
            'source_type' => PotentialSourceType::CommunityServicePublication,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Potensi terverifikasi tetapi status terlarang / metadata tidak lengkap
        foreach ([
            PotentialActivityStatus::PendingConfirmation,
            PotentialActivityStatus::Inactive,
            PotentialActivityStatus::NotApplicable,
        ] as $disallowedStatus) {
            VillagePotential::factory()->verified($admin)->create([
                'village_profile_id' => $profile->id,
                'title' => 'Potensi Dilarang '.$disallowedStatus->value,
                'data_year' => 2025,
                'source_type' => PotentialSourceType::OfficialStatistics,
                'source_name' => 'BPS',
                'activity_status' => $disallowedStatus,
                'is_active' => true,
            ]);
        }

        VillagePotential::factory()->verified($admin)->historical(2021, 2021)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Historis Tanpa Tahun',
            'data_year' => null,
            'is_active' => true,
        ]);
        VillagePotential::factory()->verified($admin)->historical(2021, 2021)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Historis Tanpa Sumber',
            'source_name' => null,
            'is_active' => true,
        ]);

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->has('officials', 1)
                ->where('officials.0.id', $eligibleOfficial->id)
                ->where('officials.0.name', 'H. Abdul Majid')
                ->has('potentials', 2)
                ->where('potentials.0.id', $activePotential->id)
                ->where('potentials.0.is_historical', false)
                ->where('potentials.0.data_year', 2026)
                ->where('potentials.1.id', $historicalPotential->id)
                ->where('potentials.1.is_historical', true)
                ->where('potentials.1.activity_status_label', 'Data Historis')
                ->where('potentials.1.data_year', 2021)
                ->where('potentials.1.source_name', 'Jurnal Abdi Bhayangkara Vol. 3'),
            );
    }

    public function test_seeded_empty_officials_and_potentials_produce_empty_state_without_dummy_data(): void
    {
        $this->seed(VillageProfileSeeder::class);

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->has('officials', 0)
                ->has('potentials', 0),
            );
    }

    public function test_pepebot_withholds_unverified_officials_and_empty_slots_and_answers_honestly(): void
    {
        config(['pepebot.enabled' => false]);
        Http::preventStrayRequests();

        $this->seed([
            VillageProfileSeeder::class,
            VillageKnowledgeSeeder::class,
        ]);

        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        // Buat slot kosong dipaksa verified + pejabat belum terverifikasi
        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => null,
            'role_title' => 'Jabatan Kosong',
        ]);
        VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Kandidat Belum Resmi',
            'role_title' => 'Kepala Desa Uji',
            'is_verified' => false,
        ]);

        // Saat belum ada pejabat layak -> jawab belum tersedia & tidak menyebut nama belum terverifikasi
        $emptyResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa nama Kepala Desa dan daftar perangkat Desa Pepe?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval');

        $emptyAnswer = (string) $emptyResponse->json('answer');
        $this->assertStringContainsString('belum tersedia', mb_strtolower($emptyAnswer));
        $this->assertStringNotContainsString('Kandidat Belum Resmi', $emptyAnswer);

        // Tambahkan 1 pejabat resmi yang memenuhi seluruh syarat
        $official = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Drs. Sutrisno Resmi',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'scope' => 'Memimpin penyelenggaraan pemerintahan Desa Pepe.',
            'is_active' => true,
        ]);
        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.verify', $official))->assertRedirect();

        $verifiedResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa nama Kepala Desa Pepe saat ini?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval');

        $verifiedAnswer = (string) $verifiedResponse->json('answer');
        $this->assertStringContainsString('Drs. Sutrisno Resmi', $verifiedAnswer);
        $this->assertStringNotContainsString('Kandidat Belum Resmi', $verifiedAnswer);
        $this->assertStringNotContainsString('Jabatan Kosong', $verifiedAnswer);

        // Pastikan profil-desa di repository tidak lagi mengklaim nama kepala desa "belum tersedia"
        $entries = app(VillageKnowledgeRepository::class)->all();
        $profileEntry = collect($entries)->firstWhere('id', 'profil-desa');
        $this->assertIsArray($profileEntry);
        $this->assertStringContainsString('1 perangkat desa terverifikasi tersedia', $profileEntry['summary']);
        $this->assertStringNotContainsString('nama kepala/perangkat desa, jumlah penduduk', $profileEntry['summary']);
    }

    public function test_pepebot_distinguishes_active_potentials_from_historical_archives_and_excludes_ineligible_statuses(): void
    {
        config(['pepebot.enabled' => false]);
        Http::preventStrayRequests();

        $this->seed([
            VillageProfileSeeder::class,
            VillageKnowledgeSeeder::class,
        ]);

        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        // 1 potensi historis valid, 0 potensi aktif saat ini, plus status terlarang
        VillagePotential::factory()->verified($admin)->historical(2021, 2021)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Budidaya Lele Pondok Sedati Asri',
            'tag' => 'Perikanan Air Tawar',
            'description' => 'Program pelatihan masa pandemi di lingkungan RT 17.',
            'source_name' => 'Jurnal Abdi Bhayangkara',
            'source_type' => PotentialSourceType::CommunityServicePublication,
            'confirmation_note' => 'CATATAN INTERNAL POTENSI RAHASIA',
            'is_active' => true,
        ]);

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Pending Tersembunyi',
            'data_year' => 2025,
            'source_name' => 'Draft',
            'source_type' => PotentialSourceType::Other,
            'activity_status' => PotentialActivityStatus::PendingConfirmation,
        ]);

        // Pertanyaan potensi saat ini ketika hanya ada data historis -> harus menyatakan potensi aktif belum tersedia
        $currentResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja potensi Desa Pepe yang aktif saat ini?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval');

        $currentAnswer = (string) $currentResponse->json('answer');
        $this->assertStringContainsString('belum ada data potensi aktif Desa Pepe yang terkonfirmasi', $currentAnswer);
        $this->assertStringNotContainsString('Budidaya Lele Pondok Sedati Asri', $currentAnswer);
        $this->assertStringNotContainsString('Potensi Pending Tersembunyi', $currentAnswer);
        $this->assertStringNotContainsString('CATATAN INTERNAL POTENSI RAHASIA', $currentAnswer);

        // Pertanyaan sejarah/historis -> menggunakan data historis valid beserta label, tahun, dan sumber
        $historyResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana riwayat data historis budidaya lele tahun 2021?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval');

        $historyAnswer = (string) $historyResponse->json('answer');
        $this->assertStringContainsString('Data Historis', $historyAnswer);
        $this->assertStringContainsString('2021', $historyAnswer);
        $this->assertStringContainsString('Jurnal Abdi Bhayangkara', $historyAnswer);
        $this->assertStringNotContainsString('CATATAN INTERNAL POTENSI RAHASIA', $historyAnswer);

        // Tambahkan 1 potensi aktif terkonfirmasi resmi
        $activePotential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Agrowisata Kebun Belimbing Pepe',
            'tag' => 'Agrowisata',
            'description' => 'Kebun petik belimbing warga yang beroperasi aktif.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);
        $this->actingAs($admin)->patch(route('admin.portal-settings.potentials.verify', $activePotential))->assertRedirect();

        $activeResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja potensi Desa Pepe yang aktif saat ini?',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval')
            ->assertJsonPath('sources.0.is_sample', false);

        $activeAnswer = (string) $activeResponse->json('answer');
        $this->assertStringContainsString('Agrowisata Kebun Belimbing Pepe', $activeAnswer);
        $this->assertStringContainsString('2026', $activeAnswer);
    }

    public function test_query_failure_marks_officials_and_potentials_unavailable_instead_of_empty(): void
    {
        $this->seed([
            VillageProfileSeeder::class,
            VillageKnowledgeSeeder::class,
        ]);

        Schema::dropIfExists('village_officials');
        Schema::dropIfExists('village_potentials');

        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();

        $entries = $repository->all();

        $officialIndex = collect($entries)->firstWhere('id', 'perangkat-desa');
        $this->assertIsArray($officialIndex);
        $this->assertFalse($officialIndex['is_verified']);
        $this->assertStringContainsString('sedang tidak tersedia', mb_strtolower($officialIndex['summary']));
        $this->assertStringNotContainsString('belum tersedia saat ini', mb_strtolower($officialIndex['summary']));

        $potentialIndex = collect($entries)->firstWhere('id', 'potensi-desa');
        $this->assertIsArray($potentialIndex);
        $this->assertFalse($potentialIndex['is_verified']);
        $this->assertStringContainsString('sedang tidak tersedia', mb_strtolower($potentialIndex['summary']));
        $this->assertStringNotContainsString('belum ada data potensi aktif', mb_strtolower($potentialIndex['summary']));
    }

    public function test_same_reference_url_and_aggregate_individual_entries_are_never_deduplicated_away(): void
    {
        config(['pepebot.enabled' => false]);
        Http::preventStrayRequests();

        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        // Buat 2 entri manual berbeda yang sama-sama memiliki URL identik `/profil-desa`
        VillageKnowledge::factory()->verified()->create([
            'slug' => 'sejarah-pepe-topik',
            'title' => 'Sejarah Berdirinya Desa Pepe',
            'category' => 'Sejarah Desa',
            'reference_url' => '/profil-desa',
            'keywords' => ['sejarah berdirinya pepe', 'asal usul desa pepe'],
            'summary' => 'Catatan asal usul sejarah Desa Pepe.',
            'is_active' => true,
        ]);
        VillageKnowledge::factory()->verified()->create([
            'slug' => 'visi-misi-pepe-topik',
            'title' => 'Visi dan Misi Desa Pepe',
            'category' => 'Visi Misi',
            'reference_url' => '/profil-desa',
            'keywords' => ['sejarah berdirinya pepe', 'visi misi pembangunan'],
            'summary' => 'Ringkasan visi dan misi pembangunan Desa Pepe.',
            'is_active' => true,
        ]);

        $response = $this->postJson(route('pepebot.ask'), [
            'message' => 'Ceritakan sejarah berdirinya pepe dan visi misi pembangunan',
        ])->assertOk()
            ->assertJsonPath('mode', 'retrieval');

        $sources = $response->json('sources');
        $titles = array_column($sources, 'title');
        $sameUrlCount = count(array_filter(
            array_column($sources, 'url'),
            static fn (string $url): bool => $url === '/profil-desa',
        ));
        $this->assertSame(2, $sameUrlCount);
        $this->assertContains('Sejarah Berdirinya Desa Pepe', $titles);
        $this->assertContains('Visi dan Misi Desa Pepe', $titles);

        // Pastikan agregat & individual pejabat/potensi punya ID unik tanpa duplikasi atau saling timpa
        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Siti Aminah',
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
        ]);

        $entries = app(VillageKnowledgeRepository::class)->all();
        $ids = array_column($entries, 'id');

        $this->assertCount(count(array_unique($ids)), $ids);
        $this->assertContains('perangkat-desa', $ids);
        $this->assertContains('perangkat:'.$official->id, $ids);
    }

    public function test_gemini_prompt_includes_official_and_potential_temporal_rules_and_keeps_cache_sync_on_restore(): void
    {
        config([
            'pepebot.enabled' => true,
            'pepebot.provider' => 'gemini',
            'pepebot.providers.gemini.api_key' => 'fake-test-api-key',
        ]);

        $this->seed([
            VillageProfileSeeder::class,
            VillageKnowledgeSeeder::class,
        ]);

        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Ahmad Munir',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Kepala Desa Pepe dijabat oleh Ahmad Munir.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa Kepala Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'ai');

        Http::assertSent(function (HttpClientRequest $request): bool {
            $systemText = (string) ($request->data()['systemInstruction']['parts'][0]['text'] ?? '');

            return str_contains($systemText, 'Aturan khusus Pemerintah & Perangkat Desa Pepe:')
                && str_contains($systemText, 'Aturan khusus Potensi Desa & Data Historis:')
                && str_contains($systemText, 'Data Historis')
                && str_contains($systemText, 'Ahmad Munir');
        });

        // Soft delete & restore memicu invalidasi cache publik + PepeBot dan tidak memulihkan status aktif/verified
        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($admin)->delete(route('admin.portal-settings.officials.destroy', $official))->assertRedirect();
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertNotContains('perangkat:'.$official->id, array_column(app(VillageKnowledgeRepository::class)->all(), 'id'));

        $this->actingAs($admin)->post(route('admin.portal-settings.officials.restore', $official))->assertRedirect();
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertFalse((bool) $official->fresh()?->is_active);
        $this->assertFalse((bool) $official->fresh()?->is_verified);
        $this->assertNotContains('perangkat:'.$official->id, array_column(app(VillageKnowledgeRepository::class)->all(), 'id'));
    }

    public function test_unverified_parent_profile_hides_verified_officials_and_active_or_historical_potentials_everywhere(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageKnowledgeSeeder::class);

        $unverifiedProfile = VillageProfile::factory()->create([
            'is_verified' => false,
        ]);

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $unverifiedProfile->id,
            'name' => 'Pejabat Induk Belum Verifikasi',
            'role_title' => 'Kepala Desa',
            'is_active' => true,
        ]);

        $activePotential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $unverifiedProfile->id,
            'title' => 'Potensi Aktif Induk Belum Verifikasi',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        $historicalPotential = VillagePotential::factory()->verified($admin)->historical(2021, 2021)->create([
            'village_profile_id' => $unverifiedProfile->id,
            'title' => 'Potensi Historis Induk Belum Verifikasi',
            'is_active' => true,
        ]);

        // 1. Profil publik (/profil-desa & service) tetap empty state selama induk belum terverifikasi
        $publicProps = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertSame([], $publicProps['officials']);
        $this->assertSame([], $publicProps['potentials']);

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->where('villageProfile.is_verified', false)
                ->has('officials', 0)
                ->has('potentials', 0),
            );

        // 2. Repository PepeBot juga tidak mengekspos anak berdiri sendiri saat induk tidak terverifikasi
        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();
        $ids = array_column($repository->all(), 'id');

        $this->assertNotContains('perangkat:'.$official->id, $ids);
        $this->assertNotContains('potensi:'.$activePotential->id, $ids);
        $this->assertNotContains('potensi-historis:'.$historicalPotential->id, $ids);
        $this->assertNotContains('potensi-historis', $ids);

        // 3. Saat profil induk diverifikasi -> pejabat, potensi aktif, & historis otomatis tampil
        $this->actingAs($admin)->patch(route('admin.portal-settings.verify'))->assertRedirect();

        $afterVerifyProps = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertCount(1, $afterVerifyProps['officials']);
        $this->assertCount(2, $afterVerifyProps['potentials']);

        $afterVerifyIds = array_column(app(VillageKnowledgeRepository::class)->all(), 'id');
        $this->assertContains('perangkat:'.$official->id, $afterVerifyIds);
        $this->assertContains('potensi:'.$activePotential->id, $afterVerifyIds);
        $this->assertContains('potensi-historis:'.$historicalPotential->id, $afterVerifyIds);
    }

    public function test_transaction_rollback_and_direct_observer_mutations_preserve_cache_consistency(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();
        $this->seed(VillageKnowledgeSeeder::class);

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Konsisten',
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
        ]);

        // Hangatkan kedua cache
        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        // 1. Simulasi transaksi update yang gagal & rollback -> data lama di DB utuh dan data gagal tidak pernah masuk cache
        $service = app(VillageProfileService::class);
        VillageOfficial::saving(static function (): never {
            throw new RuntimeException('Simulasi gagal simpan perangkat');
        });

        try {
            $service->saveOfficial(
                profile: $profile,
                official: $official,
                attributes: [
                    'name' => 'Nama Rollback Terlarang',
                    'role_title' => 'Sekretaris Desa',
                    'category' => VillageOfficial::CATEGORY_SECRETARIAT,
                    'is_active' => true,
                ],
                photoFile: null,
                removePhoto: false,
                actorId: $admin->id,
            );
            $this->fail('Transaksi seharusnya gagal dan melempar RuntimeException.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi gagal simpan perangkat', $exception->getMessage());
        } finally {
            VillageOfficial::flushEventListeners();
            VillageOfficial::observe(PublicVillageProfileObserver::class);
        }

        $this->assertSame('Pejabat Konsisten', $official->fresh()?->name);

        $propsAfterRollback = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertSame('Pejabat Konsisten', $propsAfterRollback['officials'][0]['name']);

        $entriesAfterRollback = app(VillageKnowledgeRepository::class)->all();
        $this->assertStringNotContainsString('Nama Rollback Terlarang', json_encode($entriesAfterRollback) ?: '');

        // 2. Perubahan langsung model di luar service tetap memicu observer membersihkan kedua cache
        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $official->update(['name' => 'Pejabat Observer Langsung']);
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        // 3. Layanan savePotential, toggleActive, softDelete, dan restore melalui service menginvalidasi kedua cache pasca-commit
        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();

        $potential = $service->savePotential(
            profile: $profile,
            potential: null,
            attributes: [
                'title' => 'Potensi Commit Uji',
                'tag' => 'Ekonomi',
                'description' => 'Deskripsi potensi uji commit.',
                'data_year' => 2026,
                'source_type' => PotentialSourceType::DirectVillageConfirmation->value,
                'source_name' => 'Pemdes Pepe',
                'activity_status' => PotentialActivityStatus::ActiveConfirmed->value,
                'is_active' => true,
            ],
            imageFile: null,
            removeImage: false,
            actorId: $admin->id,
        );
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $service->toggleActive($potential, $admin->id);
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $service->softDelete($potential, $admin->id);
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        app(PublicVillageProfileService::class)->getVillageProfileProps();
        app(VillageKnowledgeRepository::class)->all();
        $service->restore($potential, $admin->id);
        $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
    }

    public function test_individual_summary_and_content_length_limits_preserve_historical_attribution_and_empty_summaries(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();
        $this->seed(VillageKnowledgeSeeder::class);

        $longScope = str_repeat('Uraian tugas pemerintahan desa yang sangat panjang. ', 20);
        $longDescription = str_repeat('Deskripsi potensi panjang yang harus dipotong secara aman oleh sistem. ', 30);

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'H. Zainal Abidin',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'scope' => $longScope,
        ]);

        $activePotential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Pertanian Panjang',
            'tag' => 'Pertanian',
            'description' => $longDescription,
            'data_year' => 2026,
            'source_type' => PotentialSourceType::OfficialVillageProfile,
            'source_name' => 'Profil Resmi Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        $historicalPotential = VillagePotential::factory()->verified($admin)->historical(2021, 2022)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Program Perikanan Terdahulu',
            'tag' => 'Perikanan',
            'description' => $longDescription,
            'source_type' => PotentialSourceType::CommunityServicePublication,
            'source_name' => 'Jurnal Pengabdian Masyarakat',
        ]);

        $entries = app(VillageKnowledgeRepository::class)->all();

        $officialEntry = collect($entries)->firstWhere('id', 'perangkat:'.$official->id);
        $this->assertIsArray($officialEntry);
        $this->assertLessThanOrEqual(500, mb_strlen($officialEntry['summary']));
        $this->assertLessThanOrEqual(1400, mb_strlen((string) $officialEntry['content']));
        $this->assertStringContainsString('H. Zainal Abidin', $officialEntry['summary']);

        $activeEntry = collect($entries)->firstWhere('id', 'potensi:'.$activePotential->id);
        $this->assertIsArray($activeEntry);
        $this->assertLessThanOrEqual(500, mb_strlen($activeEntry['summary']));
        $this->assertLessThanOrEqual(1400, mb_strlen((string) $activeEntry['content']));
        $this->assertStringContainsString('2026', $activeEntry['summary']);
        $this->assertStringContainsString('Profil Resmi Desa Pepe', $activeEntry['summary']);

        $historicalEntry = collect($entries)->firstWhere('id', 'potensi-historis:'.$historicalPotential->id);
        $this->assertIsArray($historicalEntry);
        $this->assertLessThanOrEqual(500, mb_strlen($historicalEntry['summary']));
        $this->assertLessThanOrEqual(1400, mb_strlen((string) $historicalEntry['content']));
        $this->assertStringContainsString('Data Historis - Tahun 2021', $historicalEntry['summary']);
        $this->assertStringContainsString('2021', $historicalEntry['summary']);
        $this->assertStringContainsString('Jurnal Pengabdian Masyarakat', $historicalEntry['summary']);

        // PromptBuilder juga memotong summary & content panjang serta tidak mengarang klaim dari summary kosong
        $prompt = (new PromptBuilder)->buildSystemPrompt([
            [
                'id' => 'uji-kosong',
                'title' => 'Entri Tanpa Ringkasan',
                'category' => 'Umum',
                'url' => '',
                'keywords' => ['umum'],
                'summary' => '',
                'content' => null,
                'is_verified' => true,
            ],
            [
                'id' => 'uji-panjang',
                'title' => 'Entri Ringkasan Sangat Panjang',
                'category' => 'Umum',
                'url' => '',
                'keywords' => ['panjang'],
                'summary' => str_repeat('Teks ringkasan panjang. ', 80),
                'content' => str_repeat('Teks konten panjang. ', 120),
                'is_verified' => true,
            ],
        ]);

        $this->assertStringContainsString('Entri Tanpa Ringkasan', $prompt);
        $this->assertSame(1, substr_count($prompt, '- Ringkasan:'));

        $summaryMatches = [];
        $this->assertSame(1, preg_match('/^- Ringkasan: (.+)$/m', $prompt, $summaryMatches));
        $this->assertLessThanOrEqual(1000, mb_strlen($summaryMatches[1] ?? ''));

        $contentMatches = [];
        $this->assertSame(1, preg_match('/^- Rincian Konteks: (.+)$/m', $prompt, $contentMatches));
        $this->assertLessThanOrEqual(1500, mb_strlen($contentMatches[1] ?? ''));
    }

    public function test_custom_admin_profile_summary_is_preserved_without_writing_to_database(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();
        $this->seed(VillageKnowledgeSeeder::class);

        $customSummary = 'Desa Pepe dikenal sebagai kawasan pesisir Sedati yang terus mengembangkan pelayanan warga dan data sejarah desa yang disusun resmi oleh admin.';

        $knowledge = VillageKnowledge::query()->where('slug', 'profil-desa')->firstOrFail();
        $knowledge->update(['summary' => $customSummary]);

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Kades Resmi',
            'role_title' => 'Kepala Desa',
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();
        $entries = $repository->all();

        $profileEntry = collect($entries)->firstWhere('id', 'profil-desa');
        $this->assertIsArray($profileEntry);
        $this->assertStringContainsString($customSummary, $profileEntry['summary']);
        $this->assertStringContainsString('Status dinamis terkini: 1 perangkat desa terverifikasi tersedia', $profileEntry['summary']);

        // Pastikan database village_knowledges tidak pernah ditulisi ulang oleh repository
        $this->assertSame($customSummary, $knowledge->fresh()?->summary);
    }
}
