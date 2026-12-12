<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use App\Models\VillageActivity;
use Database\Seeders\VillageActivitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_activities_index_with_search_filter_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        VillageActivity::factory()->count(11)->published()->create([
            'category' => 'Sosial',
        ]);

        $targetActivity = VillageActivity::factory()->upcoming(14)->create([
            'title' => 'Musyawarah Desa Penetapan APBDes 2027',
            'category' => 'Musyawarah',
            'location' => 'Pendopo Balai Desa Pepe',
            'publication_status' => VillageActivity::PUBLICATION_DRAFT,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activities.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/activities/index')
                ->has('activities.data', 10)
                ->where('activities.total', 12)
                ->where('activities.last_page', 2),
            );

        $this->actingAs($admin)
            ->get(route('admin.activities.index', [
                'search' => 'Pendopo Balai Desa Pepe',
                'category' => 'Musyawarah',
                'status' => 'draft',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/activities/index')
                ->has('activities.data', 1)
                ->where('activities.data.0.id', $targetActivity->id)
                ->where('activities.data.0.publication_status', VillageActivity::PUBLICATION_DRAFT)
                ->where('activities.data.0.time_status', VillageActivity::TIME_STATUS_UPCOMING),
            );
    }

    public function test_admin_can_create_draft_activity_that_is_hidden_from_public_portal(): void
    {
        $admin = User::factory()->admin()->create();
        $upcomingDate = now()->addDays(10)->format('Y-m-d');

        $response = $this->actingAs($admin)->post(route('admin.activities.store'), [
            'title' => 'Rencana Kerja Bakti Saluran Irigasi Dusun',
            'slug' => '',
            'category' => 'Sosial',
            'summary' => 'Agenda gotong royong pembersihan saluran irigasi warga Desa Pepe.',
            'description' => '<p>Kegiatan kerja bakti dilaksanakan bersama perangkat desa dan pengurus RT.</p>',
            'activity_date' => $upcomingDate,
            'start_time' => '07:00',
            'end_time' => '10:30',
            'location' => 'Balai Desa Pepe, Kecamatan Sedati',
            'organizer' => 'Pemerintah Desa Pepe',
            'publication_status' => VillageActivity::PUBLICATION_DRAFT,
        ]);

        $response->assertRedirect(route('admin.activities.index'));

        $created = VillageActivity::query()
            ->where('slug', 'rencana-kerja-bakti-saluran-irigasi-dusun')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame(VillageActivity::PUBLICATION_DRAFT, $created->publication_status);
        $this->assertSame('07.00 – 10.30 WIB', $created->resolvedTimeLabel());
        $this->assertSame(VillageActivity::TIME_STATUS_UPCOMING, $created->resolveTimeStatus());

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/kegiatan/index')
                ->has('activities', 0),
            );

        $this->get(route('kegiatan.show', $created->slug))
            ->assertNotFound();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('homeActivities', 0),
            );
    }

    public function test_admin_can_publish_edit_and_replace_image_while_sanitizing_html(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $firstImage = UploadedFile::fake()->image('kegiatan-awal.jpg', 800, 500);
        $upcomingDate = now()->addDays(15)->format('Y-m-d');

        $this->actingAs($admin)->post(route('admin.activities.store'), [
            'title' => 'Posyandu Balita Terpadu RW 02',
            'slug' => 'posyandu-balita-terpadu-rw-02',
            'category' => 'Kesehatan',
            'summary' => 'Pemeriksaan tumbuh kembang balita dan konsultasi gizi keluarga.',
            'description' => '<p>Warga diharap membawa <strong>Buku KIA</strong>.</p><script>alert(1)</script><p onclick="evil()">Pemeriksaan gratis.</p><a href="javascript:alert(2)">Tautan Berbahaya</a>',
            'activity_date' => $upcomingDate,
            'start_time' => '08:00',
            'end_time' => '11:00',
            'location' => 'Poskesdes Desa Pepe',
            'organizer' => 'Kader Posyandu Desa Pepe',
            'image' => $firstImage,
            'image_attribution' => 'Dokumentasi internal simulasi',
            'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Sample.jpg',
            'source_name' => 'Website Resmi Desa Pepe',
            'source_url' => 'https://pepe-sedati.desa.id/',
            'publication_status' => VillageActivity::PUBLICATION_PUBLISHED,
            'is_featured' => true,
        ])->assertRedirect(route('admin.activities.index'));

        $activity = VillageActivity::query()
            ->where('slug', 'posyandu-balita-terpadu-rw-02')
            ->firstOrFail();

        $firstImagePath = $activity->image_path;

        $this->assertNotNull($firstImagePath);
        Storage::disk('public')->assertExists($firstImagePath);
        $this->assertStringNotContainsString('<script', $activity->description);
        $this->assertStringNotContainsString('onclick', $activity->description);
        $this->assertStringNotContainsString('javascript:', $activity->description);
        $this->assertStringContainsString('<strong>Buku KIA</strong>', $activity->description);

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/kegiatan/index')
                ->has('activities', 1)
                ->where('activities.0.slug', $activity->slug)
                ->where('activities.0.status', VillageActivity::TIME_STATUS_UPCOMING),
            );

        $this->get(route('kegiatan.show', $activity->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/kegiatan/show')
                ->where('activity.title', 'Posyandu Balita Terpadu RW 02')
                ->where('activity.imageAttribution', 'Dokumentasi internal simulasi'),
            );

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('homeActivities', 1)
                ->where('homeActivities.0.slug', $activity->slug),
            );

        $replacementImage = UploadedFile::fake()->image('kegiatan-baru.webp', 900, 600);
        $pastDate = now()->subDays(5)->format('Y-m-d');

        $this->actingAs($admin)->put(route('admin.activities.update', $activity), [
            'title' => 'Laporan Posyandu Balita Terpadu RW 02',
            'slug' => 'posyandu-balita-terpadu-rw-02',
            'category' => 'Kesehatan',
            'summary' => 'Rekap pelaksanaan posyandu balita dan edukasi gizi Desa Pepe.',
            'description' => '<p>Kegiatan telah terlaksana dengan lancar dan tertib.</p>',
            'activity_date' => $pastDate,
            'location' => 'Poskesdes Desa Pepe',
            'organizer' => 'Kader Posyandu Desa Pepe',
            'image' => $replacementImage,
            'publication_status' => VillageActivity::PUBLICATION_PUBLISHED,
            'is_featured' => false,
        ])->assertRedirect(route('admin.activities.index'));

        $updated = $activity->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Laporan Posyandu Balita Terpadu RW 02', $updated->title);
        $this->assertSame(VillageActivity::TIME_STATUS_COMPLETED, $updated->resolveTimeStatus());
        $this->assertNotSame($firstImagePath, $updated->image_path);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists((string) $updated->image_path);
    }

    public function test_admin_delete_restore_and_force_delete_preserve_shared_images_across_activities_and_news(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $sharedFile = UploadedFile::fake()->image('shared-event.png', 800, 450);
        $sharedPath = $sharedFile->store('portal/kegiatan', 'public');

        $linkedNews = News::factory()->published()->create(['image_path' => $sharedPath]);
        $first = VillageActivity::factory()->published()->create(['image_path' => $sharedPath]);
        $second = VillageActivity::factory()->published()->create(['image_path' => $sharedPath]);

        $this->actingAs($admin)
            ->delete(route('admin.activities.destroy', $first))
            ->assertRedirect(route('admin.activities.index'));

        $this->assertSoftDeleted('village_activities', ['id' => $first->id]);
        Storage::disk('public')->assertExists($sharedPath);
        $this->get(route('kegiatan.show', $first->slug))->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.activities.restore', $first))
            ->assertRedirect();

        $restored = $first->fresh();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertSame(VillageActivity::PUBLICATION_DRAFT, $restored->publication_status);

        $this->actingAs($admin)->delete(route('admin.activities.destroy', $first));
        $this->actingAs($admin)
            ->delete(route('admin.activities.force-destroy', $first))
            ->assertRedirect();

        $this->assertDatabaseMissing('village_activities', ['id' => $first->id]);
        Storage::disk('public')->assertExists($sharedPath);

        $this->actingAs($admin)->delete(route('admin.activities.destroy', $second));
        $this->actingAs($admin)->delete(route('admin.activities.force-destroy', $second));

        // Still referenced by News record, so file must stay
        Storage::disk('public')->assertExists($sharedPath);

        // Once News record is removed too, next unreferenced cleanup can remove an unlinked image
        $linkedNews->forceDelete();

        $standaloneFile = UploadedFile::fake()->image('standalone-event.jpg', 800, 450);
        $standalonePath = $standaloneFile->store('portal/kegiatan', 'public');
        $standalone = VillageActivity::factory()->published()->create(['image_path' => $standalonePath]);

        $this->actingAs($admin)->delete(route('admin.activities.destroy', $standalone));
        $this->actingAs($admin)->delete(route('admin.activities.force-destroy', $standalone));

        Storage::disk('public')->assertMissing($standalonePath);
    }

    public function test_non_admin_and_guests_cannot_access_admin_activities_crud_and_invalid_inputs_are_rejected(): void
    {
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();
        $activity = VillageActivity::factory()->published()->create();

        $this->get(route('admin.activities.index'))->assertRedirect(route('login'));
        $this->post(route('admin.activities.store'), [])->assertRedirect(route('login'));

        $this->actingAs($warga)->get(route('admin.activities.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.activities.create'))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.activities.store'), [])->assertForbidden();
        $this->actingAs($warga)->get(route('admin.activities.edit', $activity))->assertForbidden();
        $this->actingAs($warga)->put(route('admin.activities.update', $activity), [])->assertForbidden();
        $this->actingAs($warga)->delete(route('admin.activities.destroy', $activity))->assertForbidden();

        $svgFile = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');

        $this->actingAs($admin)
            ->post(route('admin.activities.store'), [
                'title' => 'Kegiatan Dengan SVG',
                'slug' => $activity->slug,
                'category' => 'Sosial',
                'summary' => 'Ringkasan kegiatan yang valid secara panjang teks.',
                'description' => '<p>Deskripsi kegiatan valid untuk pengujian.</p>',
                'activity_date' => '2026-12-10',
                'start_time' => '25:99',
                'location' => 'Balai Desa Pepe',
                'image' => $svgFile,
                'publication_status' => VillageActivity::PUBLICATION_DRAFT,
            ])
            ->assertSessionHasErrors(['slug', 'start_time', 'image']);
    }

    public function test_verified_village_activity_seeder_populates_seven_completed_activities_and_renders_publicly(): void
    {
        $this->seed(VillageActivitySeeder::class);
        $this->seed(VillageActivitySeeder::class);

        $this->assertSame(7, VillageActivity::query()->published()->count());

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/kegiatan/index')
                ->has('activities', 7),
            );
    }
}
