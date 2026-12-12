<?php

namespace Tests\Feature;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillageKnowledge;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageService;
use App\Services\PepeBot\PromptBuilder;
use App\Services\PepeBot\VillageKnowledgeRepository;
use Database\Seeders\VillageKnowledgeSeeder;
use Database\Seeders\VillageProfileSeeder;
use Database\Seeders\VillageServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PepeBotRelevanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pepebot.enabled' => false]);
        RateLimiter::clear('127.0.0.1');
        Http::preventStrayRequests();
    }

    protected function seedPortalCatalog(): void
    {
        $this->seed([
            VillageProfileSeeder::class,
            VillageServiceSeeder::class,
            VillageKnowledgeSeeder::class,
        ]);
    }

    public function test_scenario_a_profile_address_postal_code_and_service_hours_rank_accurately(): void
    {
        $this->seedPortalCatalog();

        $addressResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Dimana alamat Kantor Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('/profil-desa', $addressResponse->json('sources.0.url'));
        $this->assertStringContainsString('Jalan H. Soelaiman No. 1', (string) $addressResponse->json('answer'));

        $postalResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa kode pos Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('/profil-desa', $postalResponse->json('sources.0.url'));
        $this->assertStringContainsString('61253', (string) $postalResponse->json('answer'));

        $hoursEmptyResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Jam pelayanan Desa Pepe jam berapa?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('/profil-desa', $hoursEmptyResponse->json('sources.0.url'));
        $this->assertStringContainsString('jam operasional', mb_strtolower((string) $hoursEmptyResponse->json('answer')));
        $this->assertStringContainsString('menunggu verifikasi resmi', mb_strtolower((string) $hoursEmptyResponse->json('answer')));
    }

    public function test_scenario_b_and_c_services_and_adminduk_return_full_requirements_and_flows_in_retrieval(): void
    {
        $this->seedPortalCatalog();

        $catalogResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja layanan yang tersedia di Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('/layanan', $catalogResponse->json('sources.0.url'));
        $this->assertStringContainsString('PLAVON', (string) $catalogResponse->json('answer'));

        $plavonResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Layanan apa saja yang diurus lewat PLAVON?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('/layanan', $plavonResponse->json('sources.0.url'));
        $this->assertStringContainsString('Kartu Keluarga', (string) $plavonResponse->json('answer'));

        // Syarat Surat Keterangan Domisili harus menampilkan persyaratan & alur nyata pada mode retrieval
        $domisiliResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa syarat membuat surat keterangan domisili tempat tinggal?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $domisiliAnswer = (string) $domisiliResponse->json('answer');
        $this->assertStringContainsString('Surat Keterangan Domisili Tempat Tinggal', $domisiliResponse->json('sources.0.title'));
        $this->assertStringContainsString('Persyaratan:', $domisiliAnswer);
        $this->assertStringContainsString('Alur:', $domisiliAnswer);
        $this->assertStringContainsString('Kantor Desa Pepe', $domisiliAnswer);

        // Adminduk: KK hilang
        $kkResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana cara mengurus KK hilang?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $kkAnswer = (string) $kkResponse->json('answer');
        $this->assertSame('Kartu Keluarga (KK)', $kkResponse->json('sources.0.title'));
        $this->assertStringContainsString('Sub-layanan KK Hilang', $kkAnswer);
        $this->assertStringContainsString('Kepolisian', $kkAnswer);
        $this->assertStringContainsString('Alur:', $kkAnswer);

        // Adminduk: Pindah masuk
        $pindahResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa syarat pindah masuk ke Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('Pindah Masuk', $pindahResponse->json('sources.0.title'));
        $this->assertStringContainsString('SKPWNI', (string) $pindahResponse->json('answer'));

        // Adminduk: Akta kematian
        $aktaKematianResponse = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa syarat mengurus akta kematian via PLAVON?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('Akta Kematian', $aktaKematianResponse->json('sources.0.title'));
        $this->assertStringContainsString('Persyaratan:', (string) $aktaKematianResponse->json('answer'));

        // Adminduk: Akta kelahiran anak belum masuk KK & sudah masuk KK
        $aktaBelumKk = $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana cara membuat akta kelahiran anak belum masuk KK?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $aktaBelumAnswer = (string) $aktaBelumKk->json('answer');
        $this->assertSame('Akta Kelahiran', $aktaBelumKk->json('sources.0.title'));
        $this->assertStringContainsString('F1.01', $aktaBelumAnswer);
        $this->assertStringContainsString('Balai Desa', $aktaBelumAnswer);
        $this->assertStringContainsString('Jika anak SUDAH masuk KK:', $aktaBelumAnswer);

        $aktaSudahKk = $this->postJson(route('pepebot.ask'), [
            'message' => 'Syarat akta kelahiran anak sudah masuk KK lewat PLAVON?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $aktaSudahAnswer = (string) $aktaSudahKk->json('answer');
        $this->assertSame('Akta Kelahiran', $aktaSudahKk->json('sources.0.title'));
        $this->assertStringContainsString('Anak Sudah Masuk KK', $aktaSudahAnswer);
        $this->assertStringContainsString('buku nikah', mb_strtolower($aktaSudahAnswer));
    }

    public function test_scenario_d_officials_prioritize_specific_and_list_honestly_without_unverified_names(): void
    {
        $this->seedPortalCatalog();
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Bakal Calon Kades Rahasia',
            'role_title' => 'Kepala Desa',
            'is_verified' => false,
            'is_active' => true,
        ]);

        // Ketika semua belum terverifikasi -> perangkat-desa mengalahkan profil-desa dan tidak membocorkan nama draf
        $unverifiedKades = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa kepala desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertSame('Pemerintah & Perangkat Desa Pepe', $unverifiedKades->json('sources.0.title'));
        $this->assertStringContainsString('belum tersedia', mb_strtolower((string) $unverifiedKades->json('answer')));
        $this->assertStringNotContainsString('Bakal Calon Kades Rahasia', (string) $unverifiedKades->json('answer'));

        // Tambahkan 2 pejabat terverifikasi
        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'H. Ahmad Munir',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'sort_order' => 1,
        ]);
        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Siti Aminah, S.AP',
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
            'sort_order' => 2,
        ]);

        $specificKades = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa kepala desa Pepe sekarang?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertStringContainsString('H. Ahmad Munir', (string) $specificKades->json('answer'));
        $this->assertStringNotContainsString('Bakal Calon Kades Rahasia', (string) $specificKades->json('answer'));

        $aggregateList = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa saja perangkat desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $listAnswer = (string) $aggregateList->json('answer');
        $this->assertSame('Pemerintah & Perangkat Desa Pepe', $aggregateList->json('sources.0.title'));
        $this->assertStringContainsString('H. Ahmad Munir', $listAnswer);
        $this->assertStringContainsString('Siti Aminah, S.AP', $listAnswer);
    }

    public function test_scenario_e_potentials_separate_active_vs_historical_data(): void
    {
        $this->seedPortalCatalog();
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Budi Daya Perikanan & Tambak Bandeng',
            'tag' => 'Perikanan & Pangan',
            'description' => 'Tambak bandeng dan udang warga Desa Pepe yang masih aktif beroperasi.',
            'data_year' => 2025,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        VillagePotential::factory()->verified($admin)->historical(2019, 2019)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Program KUD Mina Bahari Lama',
            'tag' => 'Perikanan Historis',
            'description' => 'Program koperasi perikanan periode 2019 dalam catatan arsip desa.',
            'source_type' => PotentialSourceType::CommunityServicePublication,
            'source_name' => 'Arsip RPJMDes 2019',
            'is_active' => true,
        ]);

        $activeQuery = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja potensi aktif Desa Pepe saat ini?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $activeAnswer = (string) $activeQuery->json('answer');
        $this->assertStringContainsString('Budi Daya Perikanan & Tambak Bandeng', $activeAnswer);
        $this->assertStringNotContainsString('Program KUD Mina Bahari Lama', $activeAnswer);

        $historicalQuery = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apakah data arsip potensi historis Program KUD Mina Bahari Lama berarti usaha itu masih berjalan saat ini?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $historicalAnswer = (string) $historicalQuery->json('answer');
        $this->assertStringContainsString('Data Historis', $historicalAnswer);
        $this->assertStringContainsString('2019', $historicalAnswer);
        $this->assertStringContainsString('Arsip RPJMDes 2019', $historicalAnswer);
        $this->assertStringContainsString('bukan jaminan kegiatan masih berjalan saat ini', $historicalAnswer);
    }

    public function test_scenario_f_umkm_handles_specific_products_privacy_empty_and_unavailable_states(): void
    {
        $this->seedPortalCatalog();

        // 1. Katalog kosong
        $emptyRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apakah ada UMKM frozen food di Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');
        $this->assertStringContainsString('belum ada data pelaku usaha UMKM terverifikasi resmi', (string) $emptyRes->json('answer'));

        // 2. Populasi UMKM terverifikasi (1 publik kontak, 1 privat)
        $admin = User::factory()->admin()->create();

        Umkm::factory()->verified($admin)->withPublicContact('081234567890')->create([
            'name' => 'Pepe Frozen Food Berkah',
            'slug' => 'pepe-frozen-food-berkah',
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'short_description' => 'Menjual aneka frozen food olahan ikan siap saji.',
            'description' => 'Produk nugget dan otak-otak ikan kemasan beku.',
            'address' => 'Dusun Pepe RT 02 RW 01',
        ]);

        Umkm::factory()->verified($admin)->create([
            'name' => 'Dapur Kerupuk Ikan Mina',
            'slug' => 'dapur-kerupuk-ikan-mina',
            'category' => Umkm::CATEGORY_FISHERY,
            'short_description' => 'Produksi kerupuk ikan bandeng hasil tambak.',
            'address' => 'Dusun Krajan RT 01 RW 02',
            'source_contact' => '081900001234',
            'public_contact' => '081900005678',
            'is_contact_public' => false,
        ]);

        $frozenRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apakah ada UMKM frozen food dan bagaimana cara menghubunginya?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $frozenAnswer = (string) $frozenRes->json('answer');
        $this->assertSame('/umkm/pepe-frozen-food-berkah', $frozenRes->json('sources.0.url'));
        $this->assertStringContainsString('081234567890', $frozenAnswer);
        $this->assertStringContainsString('nugget dan otak-otak', $frozenAnswer);

        $kerupukRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana kontak Dapur Kerupuk Ikan Mina?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $kerupukAnswer = (string) $kerupukRes->json('answer');
        $this->assertSame('/umkm/dapur-kerupuk-ikan-mina', $kerupukRes->json('sources.0.url'));
        $this->assertStringContainsString('tidak dipublikasikan secara publik', $kerupukAnswer);
        $this->assertStringNotContainsString('081900001234', $kerupukAnswer);
        $this->assertStringNotContainsString('081900005678', $kerupukAnswer);

        // 3. Simulasi sumber UMKM tidak tersedia saat pembacaan DB gagal
        Schema::dropIfExists('umkms');
        app(VillageKnowledgeRepository::class)->clearCache();

        $unavailableRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja UMKM yang tersedia di katalog Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $this->assertStringContainsString('sedang tidak tersedia', mb_strtolower((string) $unavailableRes->json('answer')));
    }

    public function test_scenario_g_multi_domain_queries_retrieve_balanced_contexts_when_relevant(): void
    {
        $this->seedPortalCatalog();
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Budi Daya Perikanan & Tambak Bandeng',
            'tag' => 'Perikanan & Pangan',
            'description' => 'Tambak ikan bandeng dan udang warga Desa Pepe.',
            'data_year' => 2025,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Sentra Pengolahan Hasil Ikan & Terasi',
            'tag' => 'Ekonomi Kreatif',
            'description' => 'Kegiatan pengolahan hasil perikanan desa.',
            'data_year' => 2025,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        // Kasus 1: Data UMKM belum ada -> tetap mengambil potensi perikanan DAN menyatakan katalog UMKM kosong
        $multiEmptyUmkm = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa potensi perikanan Desa Pepe dan apakah ada usaha pengolahan hasil ikan?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $emptyUmkmUrls = array_column($multiEmptyUmkm->json('sources'), 'url');
        $this->assertContains('/profil-desa#potensi-desa', $emptyUmkmUrls);
        $this->assertContains('/umkm', $emptyUmkmUrls);
        $this->assertStringContainsString('belum ada data pelaku usaha UMKM terverifikasi resmi', (string) $multiEmptyUmkm->json('answer'));

        // Kasus 2: Tambahkan UMKM pengolahan hasil ikan -> kedua domain hadir dalam top 3 & jawaban
        Umkm::factory()->verified($admin)->create([
            'name' => 'Dapur Kerupuk Ikan Mina',
            'slug' => 'dapur-kerupuk-ikan-mina',
            'category' => Umkm::CATEGORY_FISHERY,
            'short_description' => 'Usaha pengolahan hasil ikan bandeng dan kerupuk tambak.',
            'address' => 'Dusun Krajan RT 01 RW 02',
        ]);

        $multiPopulated = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa potensi perikanan Desa Pepe dan apakah ada usaha pengolahan hasil ikan?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $populatedUrls = array_column($multiPopulated->json('sources'), 'url');
        $this->assertContains('/profil-desa#potensi-desa', $populatedUrls);
        $this->assertContains('/umkm/dapur-kerupuk-ikan-mina', $populatedUrls);
        $this->assertStringContainsString('Dapur Kerupuk Ikan Mina', (string) $multiPopulated->json('answer'));

        // Kasus 3: Membuka usaha & layanan administrasi
        $openBusiness = $this->postJson(route('pepebot.ask'), [
            'message' => 'Saya ingin membuka usaha, layanan administrasi apa yang perlu saya ketahui?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $openBusinessAnswer = (string) $openBusiness->json('answer');
        $this->assertSame('Surat Keterangan Domisili Usaha', $openBusiness->json('sources.0.title'));
        $this->assertStringContainsString('Persyaratan:', $openBusinessAnswer);
    }

    public function test_scenario_h_out_of_knowledge_queries_avoid_fabrication_or_false_fallbacks(): void
    {
        $this->seedPortalCatalog();

        // 1. Ketua RT tidak ada di KB -> harus jatuh ke mode fallback, bukan Surat Keterangan Beda Nama / Kematian
        $rtRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa nama seluruh ketua RT di Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'fallback');

        $this->assertStringContainsString('belum tersedia atau belum terverifikasi', (string) $rtRes->json('answer'));

        // 2. Topik tidak ada di KB walau menyebut Desa Pepe -> harus fallback
        $trainRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apakah Desa Pepe memiliki jadwal kereta bandara?',
        ])->assertOk()->assertJsonPath('mode', 'fallback');

        $this->assertSame('fallback', $trainRes->json('mode'));

        // 3. Jumlah penduduk saat ini belum terverifikasi -> jujur menunggu verifikasi
        $popRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa jumlah penduduk Desa Pepe sekarang?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $popAnswer = mb_strtolower((string) $popRes->json('answer'));
        $this->assertSame('/profil-desa', $popRes->json('sources.0.url'));
        $this->assertStringContainsString('jumlah penduduk', $popAnswer);
        $this->assertStringContainsString('menunggu verifikasi resmi', $popAnswer);

        // 4. Biaya pasti seluruh layanan -> jujur menyatakan belum tersedia pada data layanan portal
        $feeRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa biaya pasti untuk semua layanan desa?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $feeAnswer = mb_strtolower((string) $feeRes->json('answer'));
        $this->assertStringContainsString('belum tersedia', $feeAnswer);
        $this->assertDoesNotMatchRegularExpression('/rp\s*\d+/i', $feeAnswer);
    }

    public function test_scenario_i_word_boundary_prevents_substring_false_positives_and_preserves_compounds(): void
    {
        $this->seedPortalCatalog();

        VillageKnowledge::factory()->verified()->create([
            'slug' => 'sektor-pertanian-pangan',
            'title' => 'Potensi Pertanian Pangan Desa',
            'category' => 'Pertanian',
            'reference_url' => '/profil-desa',
            'keywords' => ['pertanian pangan', 'utama desa'],
            'summary' => 'Komoditas utama pertanian warga untuk pangan lokal.',
            'content' => 'Program terminasi hama tanaman dan usaha tani terpadu.',
            'is_active' => true,
        ]);

        // 'rt' tidak boleh cocok dengan 'pertanian'
        $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa nama ketua RT di wilayah ini?',
        ])->assertOk()->assertJsonPath('mode', 'fallback');

        // 'nama' tidak boleh cocok dengan 'utama'
        $namaRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa nama utama perusahaan logistik?',
        ])->assertOk()->assertJsonPath('mode', 'fallback');
        $this->assertSame('fallback', $namaRes->json('mode'));

        // 'mina' tidak boleh cocok dengan 'terminasi'
        $minaRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa program mina koperasi?',
        ])->assertOk()->assertJsonPath('mode', 'fallback');
        $this->assertSame('fallback', $minaRes->json('mode'));

        // 'Budi Daya Perikanan' tetap ditemukan baik dengan ejaan "Budi Daya" maupun "Budidaya"
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Budi Daya Perikanan Warga',
            'tag' => 'Perikanan',
            'description' => 'Pengembangan kolam ikan terpadu.',
            'data_year' => 2025,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        $budiSpaced = $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana informasi Budi Daya Perikanan di Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');
        $this->assertStringContainsString('Budi Daya Perikanan Warga', (string) $budiSpaced->json('answer'));

        $budiCombined = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apakah ada program budidaya perikanan?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');
        $this->assertStringContainsString('Budi Daya Perikanan Warga', (string) $budiCombined->json('answer'));
    }

    public function test_scenario_j_retrieval_mode_returns_untruncated_service_content_and_fee_mapping(): void
    {
        $this->seedPortalCatalog();

        // Uji pemetaan biaya & estimasi saat terisi vs null
        $domisili = VillageService::query()->where('slug', 'surat-keterangan-domisili-usaha')->firstOrFail();
        $domisili->forceFill([
            'fee_information' => 'Gratis (Rp 0) sesuai peraturan desa.',
            'estimated_duration' => '1 hari kerja saat jam pelayanan.',
        ])->save();

        // Pastikan seluruh 16 layanan aktif 8D-9B tidak melebihi batas 1500 karakter pada content
        $entries = app(VillageKnowledgeRepository::class)->all();

        foreach ($entries as $entry) {
            if (str_starts_with($entry['id'], 'service:')) {
                $this->assertLessThanOrEqual(
                    1500,
                    mb_strlen((string) ($entry['content'] ?? '')),
                    "Service content {$entry['id']} exceeded 1500 chars.",
                );
            }
        }

        // Mode retrieval menampilkan biaya terpetakan pada Domisili Usaha
        $domisiliRetrieval = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa biaya dan lama pengurusan Surat Keterangan Domisili Usaha?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $domisiliAnswer = (string) $domisiliRetrieval->json('answer');
        $this->assertStringContainsString('Gratis (Rp 0)', $domisiliAnswer);
        $this->assertStringContainsString('1 hari kerja', $domisiliAnswer);
    }

    public function test_scenario_j_gemini_mode_receives_complete_untruncated_service_content_and_fee_mapping(): void
    {
        $this->seedPortalCatalog();

        // Mode AI menerima content penuh Akta Kelahiran (tidak terpotong pada F1.01 atau Anak SUDAH masuk KK)
        config([
            'pepebot.enabled' => true,
            'pepebot.provider' => 'gemini',
            'pepebot.providers.gemini.api_key' => 'fake-test-api-key',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Berikut alur pengurusan Akta Kelahiran sesuai kondisi KK di PLAVON.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->postJson(route('pepebot.ask'), [
            'message' => 'Bagaimana syarat dan alur mengurus akta kelahiran anak belum atau sudah masuk KK?',
        ])->assertOk()->assertJsonPath('mode', 'ai');

        Http::assertSent(function (HttpClientRequest $request): bool {
            $systemText = (string) ($request->data()['systemInstruction']['parts'][0]['text'] ?? '');

            return str_contains($systemText, 'Sub-layanan Anak Sudah Masuk KK:')
                && str_contains($systemText, 'Sub-layanan Anak Belum Masuk KK (Formulir F1.01):')
                && str_contains($systemText, 'Jika anak BELUM masuk KK: datang ke Balai Desa Pepe terlebih dahulu untuk mengisi formulir F1.01.')
                && str_contains($systemText, 'Jika anak SUDAH masuk KK: buat akun/login di PLAVON')
                && str_contains($systemText, 'Biaya & Estimasi Waktu: Belum tersedia pada data layanan portal.');
        });
    }

    public function test_services_aggregate_fee_and_duration_consistency_across_all_states_and_cache(): void
    {
        $this->seedPortalCatalog();
        $repository = app(VillageKnowledgeRepository::class);
        $promptBuilder = new PromptBuilder;

        // 1. Semua kosong (0/16) -> retrieval & AI prompt konsisten menyatakan belum tersedia
        $resEmpty = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa biaya dan lama estimasi semua layanan desa?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $ansEmpty = (string) $resEmpty->json('answer');
        $this->assertStringContainsString('belum tersedia pada data portal saat ini', $ansEmpty);
        $this->assertStringContainsString('jangan menyimpulkan seluruh layanan gratis', $ansEmpty);

        $catalogEmpty = collect($repository->all())->firstWhere('id', 'layanan-katalog');
        $this->assertIsArray($catalogEmpty);
        $promptEmpty = $promptBuilder->buildSystemPrompt([$catalogEmpty]);
        $this->assertStringContainsString('belum tersedia pada data portal saat ini', $promptEmpty);

        // 2. Sebagian biaya (2/16) & sebagian estimasi (1/16) setelah cache sudah hangat
        $sktm = VillageService::query()->where('slug', 'surat-keterangan-tidak-mampu-sktm')->firstOrFail();
        $sktm->forceFill(['fee_information' => 'Gratis sesuai Perdes'])->save();

        $domisili = VillageService::query()->where('slug', 'surat-keterangan-domisili-usaha')->firstOrFail();
        $domisili->forceFill([
            'fee_information' => 'Rp 0 (tanpa pungutan)',
            'estimated_duration' => '1 hari kerja',
        ])->save();

        // Perubahan setelah cache hangat harus langsung terbaca tanpa cache stale
        $resPartial = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa biaya dan estimasi semua layanan desa?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $ansPartial = (string) $resPartial->json('answer');
        $this->assertStringContainsString('baru tersedia untuk 2 dari 16 layanan aktif', $ansPartial);
        $this->assertStringContainsString('14 layanan lainnya belum mencantumkan informasi biaya', $ansPartial);
        $this->assertStringContainsString('baru tersedia untuk 1 dari 16 layanan aktif', $ansPartial);
        $this->assertStringContainsString('15 layanan lainnya belum mencantumkan estimasi', $ansPartial);

        $catalogPartial = collect($repository->all())->firstWhere('id', 'layanan-katalog');
        $this->assertIsArray($catalogPartial);
        $promptPartial = $promptBuilder->buildSystemPrompt([$catalogPartial]);
        $this->assertStringContainsString('baru tersedia untuk 2 dari 16 layanan aktif', $promptPartial);
        $this->assertStringContainsString('baru tersedia untuk 1 dari 16 layanan aktif', $promptPartial);

        // 3. Seluruh layanan aktif memiliki biaya & estimasi (16/16)
        VillageService::query()->where('is_active', true)->update([
            'fee_information' => 'Sesuai ketentuan desa / kabupaten',
            'estimated_duration' => '1-3 hari kerja',
        ]);
        $repository->clearCache();

        $resFull = $this->postJson(route('pepebot.ask'), [
            'message' => 'Berapa biaya dan estimasi semua layanan desa?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $ansFull = (string) $resFull->json('answer');
        $this->assertStringContainsString('Seluruh 16 layanan aktif telah mencantumkan informasi biaya', $ansFull);
        $this->assertStringContainsString('Seluruh 16 layanan aktif telah mencantumkan estimasi waktu penyelesaian', $ansFull);

        $catalogFull = collect($repository->all())->firstWhere('id', 'layanan-katalog');
        $this->assertIsArray($catalogFull);
        $promptFull = $promptBuilder->buildSystemPrompt([$catalogFull]);
        $this->assertStringContainsString('Seluruh 16 layanan aktif telah mencantumkan informasi biaya', $promptFull);
    }

    public function test_aggregate_indices_surface_items_beyond_initial_highlights_safely_in_retrieval(): void
    {
        $this->seedPortalCatalog();
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::query()->firstOrFail();

        // 8 UMKM terverifikasi + 1 kandidat belum terverifikasi
        for ($i = 1; $i <= 8; $i++) {
            Umkm::factory()->verified($admin)->create([
                'name' => sprintf('Usaha Warga Urutan %02d', $i),
                'slug' => sprintf('usaha-warga-urutan-%02d', $i),
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'source_contact' => sprintf('0819000010%02d', $i),
                'public_contact' => sprintf('0812000020%02d', $i),
                'is_contact_public' => false,
                'sort_order' => $i,
            ]);
        }

        Umkm::factory()->create([
            'name' => 'Kandidat Usaha Belum Sah',
            'slug' => 'kandidat-usaha-belum-sah',
            'category' => Umkm::CATEGORY_SERVICE,
            'source_contact' => '081999990000',
        ]);

        $umkmRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja UMKM yang terdaftar di Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $umkmAnswer = (string) $umkmRes->json('answer');
        $this->assertStringContainsString('Usaha Warga Urutan 07', $umkmAnswer);
        $this->assertStringContainsString('Usaha Warga Urutan 08', $umkmAnswer);
        $this->assertSame(1, substr_count($umkmAnswer, 'Usaha Warga Urutan 01'));
        $this->assertStringNotContainsString('Kandidat Usaha Belum Sah', $umkmAnswer);
        $this->assertStringNotContainsString('0819000010', $umkmAnswer);
        $this->assertStringNotContainsString('0812000020', $umkmAnswer);

        // 8 Pejabat terverifikasi + 1 pejabat belum terverifikasi
        for ($i = 1; $i <= 8; $i++) {
            VillageOfficial::factory()->verified($admin)->create([
                'village_profile_id' => $profile->id,
                'role_title' => sprintf('Staf Urutan %02d', $i),
                'name' => sprintf('Pejabat Resmi Ke-%02d', $i),
                'category' => VillageOfficial::CATEGORY_STAFF,
                'sort_order' => $i,
            ]);
        }

        VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'role_title' => 'Calon Staf Draf',
            'name' => 'Nama Pejabat Belum Verifikasi',
            'is_verified' => false,
            'is_active' => true,
        ]);

        $officialRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Siapa saja perangkat desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $officialAnswer = (string) $officialRes->json('answer');
        $this->assertStringContainsString('Pejabat Resmi Ke-07', $officialAnswer);
        $this->assertStringContainsString('Pejabat Resmi Ke-08', $officialAnswer);
        $this->assertSame(1, substr_count($officialAnswer, 'Pejabat Resmi Ke-01'));
        $this->assertStringNotContainsString('Nama Pejabat Belum Verifikasi', $officialAnswer);

        // 7 Potensi Aktif & 7 Potensi Historis
        for ($i = 1; $i <= 7; $i++) {
            VillagePotential::factory()->verified($admin)->create([
                'village_profile_id' => $profile->id,
                'title' => sprintf('Potensi Aktif Urutan %02d', $i),
                'tag' => 'Ekonomi',
                'data_year' => 2025,
                'source_type' => PotentialSourceType::DirectVillageConfirmation,
                'source_name' => 'Pemdes Pepe',
                'activity_status' => PotentialActivityStatus::ActiveConfirmed,
                'sort_order' => $i,
            ]);

            VillagePotential::factory()->verified($admin)->historical(2019, 2019)->create([
                'village_profile_id' => $profile->id,
                'title' => sprintf('Arsip Lama Urutan %02d', $i),
                'tag' => 'Historis',
                'source_type' => PotentialSourceType::CommunityServicePublication,
                'source_name' => 'Arsip Desa 2019',
                'sort_order' => $i,
            ]);
        }

        $activePotentialRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja potensi aktif Desa Pepe saat ini?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $activePotentialAnswer = (string) $activePotentialRes->json('answer');
        $this->assertStringContainsString('Potensi Aktif Urutan 07', $activePotentialAnswer);
        $this->assertStringNotContainsString('Arsip Lama Urutan', $activePotentialAnswer);

        $historicalPotentialRes = $this->postJson(route('pepebot.ask'), [
            'message' => 'Apa saja arsip data historis potensi Desa Pepe?',
        ])->assertOk()->assertJsonPath('mode', 'retrieval');

        $historicalPotentialAnswer = (string) $historicalPotentialRes->json('answer');
        $this->assertStringContainsString('Arsip Lama Urutan 06', $historicalPotentialAnswer);
        $this->assertStringContainsString('Arsip Lama Urutan 07', $historicalPotentialAnswer);
        $this->assertStringContainsString('[Data Historis Tahun 2019]', $historicalPotentialAnswer);
    }

    public function test_service_content_length_remains_below_1500_even_with_long_fees_and_duration(): void
    {
        $this->seedPortalCatalog();

        VillageService::query()->where('is_active', true)->update([
            'fee_information' => 'Gratis (Rp 0) sesuai ketentuan pelayanan kependudukan Pemerintah Kabupaten Sidoarjo.',
            'estimated_duration' => 'Selesai dalam 3 sampai 5 hari kerja sejak berkas dinyatakan lengkap.',
        ]);

        $entries = app(VillageKnowledgeRepository::class)->all();

        foreach ($entries as $entry) {
            if (! str_starts_with($entry['id'], 'service:')) {
                continue;
            }

            $content = (string) ($entry['content'] ?? '');
            $this->assertLessThanOrEqual(
                1500,
                mb_strlen($content),
                "Service content {$entry['id']} with long fee & duration exceeded 1500 chars (actual: ".mb_strlen($content).').',
            );
        }

        $aktaEntry = collect($entries)->firstWhere('id', 'service:akta-kelahiran');
        $this->assertIsArray($aktaEntry);
        $prompt = (new PromptBuilder)->buildSystemPrompt([$aktaEntry]);

        $this->assertStringContainsString('F1.01', $prompt);
        $this->assertStringContainsString('Anak Sudah Masuk KK', $prompt);
        $this->assertStringContainsString('Anak Belum Masuk KK', $prompt);
        $this->assertStringContainsString('Gratis (Rp 0)', $prompt);
        $this->assertStringContainsString('3 sampai 5 hari kerja', $prompt);

        $pindahEntry = collect($entries)->firstWhere('id', 'service:pindah-keluar');
        $this->assertIsArray($pindahEntry);
        $this->assertStringContainsString('dalam satu kabupaten', (string) ($pindahEntry['content'] ?? ''));
    }
}
