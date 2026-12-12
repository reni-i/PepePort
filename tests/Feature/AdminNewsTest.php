<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Database\Seeders\NewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_news_index_with_search_filter_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        News::factory()->count(11)->published()->create([
            'category' => 'Pengumuman',
        ]);

        $targetNews = News::factory()->draft()->create([
            'title' => 'Pengumuman Jadwal Posyandu RW 03',
            'category' => 'Layanan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/news/index')
                ->has('news.data', 10)
                ->where('news.total', 12)
                ->where('news.last_page', 2),
            );

        $this->actingAs($admin)
            ->get(route('admin.news.index', [
                'search' => 'Posyandu RW 03',
                'category' => 'Layanan',
                'status' => 'draft',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/news/index')
                ->has('news.data', 1)
                ->where('news.data.0.id', $targetNews->id)
                ->where('news.data.0.status', News::STATUS_DRAFT),
            );
    }

    public function test_admin_can_create_draft_news_that_is_hidden_from_public_portal(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Rencana Kerja Bakti Lingkungan Minggu Depan',
            'slug' => '',
            'category' => 'Kegiatan',
            'excerpt' => 'Pengumuman rencana kegiatan kerja bakti bersama warga Desa Pepe.',
            'content' => '<p>Kerja bakti lingkungan akan dimulai pukul 06.30 WIB di Balai Desa.</p>',
            'published_at' => '2026-12-10',
            'status' => News::STATUS_DRAFT,
            'author' => 'Admin Desa Pepe',
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $created = News::query()->where('slug', 'rencana-kerja-bakti-lingkungan-minggu-depan')->first();
        $this->assertNotNull($created);
        $this->assertSame(News::STATUS_DRAFT, $created->status);

        $this->get(route('berita.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/berita/index')
                ->has('articles', 0),
            );

        $this->get(route('berita.show', $created->slug))
            ->assertNotFound();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('homeNews', 0),
            );
    }

    public function test_admin_can_publish_edit_and_replace_image_while_sanitizing_html(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $firstImage = UploadedFile::fake()->image('berita-awal.jpg', 800, 500);

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Sosialisasi Pelayanan Adminduk PLAVON',
            'slug' => 'sosialisasi-layanan-adminduk-plavon',
            'category' => 'Layanan',
            'excerpt' => 'Panduan lengkap pengajuan dokumen kependudukan secara mandiri.',
            'content' => '<p>Warga dapat mengakses <strong>PLAVON Sidoarjo</strong>.</p><script>alert(1)</script><p onclick="evil()">Paragraf aman.</p><a href="javascript:alert(2)">Tautan Berbahaya</a>',
            'image' => $firstImage,
            'published_at' => '2026-12-10',
            'status' => News::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.news.index'));

        $news = News::query()->where('slug', 'sosialisasi-layanan-adminduk-plavon')->firstOrFail();
        $firstImagePath = $news->image_path;

        $this->assertNotNull($firstImagePath);
        Storage::disk('public')->assertExists($firstImagePath);
        $this->assertStringNotContainsString('<script', $news->content);
        $this->assertStringNotContainsString('onclick', $news->content);
        $this->assertStringNotContainsString('javascript:', $news->content);
        $this->assertStringContainsString('<strong>PLAVON Sidoarjo</strong>', $news->content);

        // Terlihat pada halaman publik index dan detail
        $this->get(route('berita.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/berita/index')
                ->has('articles', 1)
                ->where('articles.0.slug', $news->slug),
            );

        $this->get(route('berita.show', $news->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/berita/show')
                ->where('article.title', 'Sosialisasi Pelayanan Adminduk PLAVON'),
            );

        // Edit & ganti gambar
        $replacementImage = UploadedFile::fake()->image('berita-baru.webp', 900, 600);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Pembaruan Sosialisasi Layanan Adminduk PLAVON',
            'slug' => 'sosialisasi-layanan-adminduk-plavon',
            'category' => 'Pengumuman',
            'excerpt' => 'Panduan terbaru pengajuan dokumen kependudukan secara mandiri.',
            'content' => '<p>Isi berita telah diperbarui dengan alur terbaru.</p>',
            'image' => $replacementImage,
            'published_at' => '2026-12-11',
            'status' => News::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.news.index'));

        $updated = $news->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Pembaruan Sosialisasi Layanan Adminduk PLAVON', $updated->title);
        $this->assertNotSame($firstImagePath, $updated->image_path);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists((string) $updated->image_path);
    }

    public function test_admin_delete_and_force_delete_preserve_shared_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $sharedFile = UploadedFile::fake()->image('shared-banner.png', 800, 450);
        $sharedPath = $sharedFile->store('portal/berita', 'public');

        $first = News::factory()->published()->create(['image_path' => $sharedPath]);
        $second = News::factory()->published()->create(['image_path' => $sharedPath]);

        // Soft delete menyembunyikan berita dari publik
        $this->actingAs($admin)
            ->delete(route('admin.news.destroy', $first))
            ->assertRedirect(route('admin.news.index'));

        $this->assertSoftDeleted('news', ['id' => $first->id]);
        Storage::disk('public')->assertExists($sharedPath);

        $this->get(route('berita.show', $first->slug))->assertNotFound();

        // Force delete item pertama tidak boleh menghapus file karena masih dipakai item kedua
        $this->actingAs($admin)
            ->delete(route('admin.news.force-destroy', $first))
            ->assertRedirect();

        $this->assertDatabaseMissing('news', ['id' => $first->id]);
        Storage::disk('public')->assertExists($sharedPath);

        // Force delete item kedua membersihkan file karena tidak ada referensi tersisa
        $this->actingAs($admin)->delete(route('admin.news.destroy', $second));
        $this->actingAs($admin)->delete(route('admin.news.force-destroy', $second));

        Storage::disk('public')->assertMissing($sharedPath);
    }

    public function test_non_admin_and_guests_cannot_access_admin_news_crud_and_invalid_uploads_are_rejected(): void
    {
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();
        $news = News::factory()->published()->create();

        $this->get(route('admin.news.index'))->assertRedirect(route('login'));
        $this->post(route('admin.news.store'), [])->assertRedirect(route('login'));

        $this->actingAs($warga)->get(route('admin.news.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.news.create'))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.news.store'), [])->assertForbidden();
        $this->actingAs($warga)->get(route('admin.news.edit', $news))->assertForbidden();
        $this->actingAs($warga)->put(route('admin.news.update', $news), [])->assertForbidden();
        $this->actingAs($warga)->delete(route('admin.news.destroy', $news))->assertForbidden();

        // Reject SVG upload & duplicate slug
        $svgFile = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');

        $this->actingAs($admin)
            ->post(route('admin.news.store'), [
                'title' => 'Berita Dengan SVG',
                'slug' => $news->slug,
                'category' => 'Pengumuman',
                'excerpt' => 'Ringkasan berita yang valid secara panjang teks.',
                'content' => '<p>Konten berita valid untuk pengujian validasi.</p>',
                'image' => $svgFile,
                'published_at' => '2026-12-10',
                'status' => News::STATUS_DRAFT,
            ])
            ->assertSessionHasErrors(['slug', 'image']);
    }

    public function test_verified_news_seeder_populates_nine_articles_and_renders_publicly(): void
    {
        $this->seed(NewsSeeder::class);
        $this->seed(NewsSeeder::class);

        $this->assertSame(9, News::query()->published()->count());

        $this->get(route('berita.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/berita/index')
                ->has('articles', 9),
            );
    }
}
