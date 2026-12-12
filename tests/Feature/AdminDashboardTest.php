<?php

namespace Tests\Feature;

use App\Enums\UmkmVerificationStatus;
use App\Models\News;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillageActivity;
use App\Models\VillageKnowledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_warga_cannot_access_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_access_dashboard_with_accurate_user_and_knowledge_statistics(): void
    {
        $adminPrimary = User::factory()->admin()->create();
        User::factory()->admin()->create();
        User::factory()->count(3)->warga()->create();

        $unknownRoleUser = User::factory()->warga()->create();
        DB::table('users')
            ->where('id', $unknownRoleUser->id)
            ->update(['role' => 'legacy_role']);

        // Active & verified (2)
        VillageKnowledge::factory()->verified($adminPrimary)->count(2)->create([
            'is_active' => true,
        ]);

        // Active & unverified (3)
        VillageKnowledge::factory()->count(3)->create([
            'is_verified' => false,
            'is_active' => true,
        ]);

        // Inactive verified (1) and inactive unverified (1) -> 2 inactive total
        VillageKnowledge::factory()->verified($adminPrimary)->inactive()->create();
        VillageKnowledge::factory()->inactive()->create(['is_verified' => false]);

        // Soft-deleted verified (1) and soft-deleted inactive (1) -> 2 trashed total
        $trashedActive = VillageKnowledge::factory()->verified($adminPrimary)->create([
            'is_active' => true,
        ]);
        $trashedActive->delete();

        $trashedInactive = VillageKnowledge::factory()->inactive()->create();
        $trashedInactive->delete();

        $this->actingAs($adminPrimary)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dashboard')
                ->where('userStats.total', 6)
                ->where('userStats.admin', 2)
                ->where('userStats.warga', 3)
                ->where('knowledgeStats.active', 5)
                ->where('knowledgeStats.verified', 2)
                ->where('knowledgeStats.unverified', 3)
                ->where('knowledgeStats.inactive', 2)
                ->where('knowledgeStats.trashed', 2),
            );
    }

    public function test_recent_knowledges_are_limited_and_do_not_leak_sensitive_or_full_content(): void
    {
        $admin = User::factory()->admin()->create();

        for ($i = 1; $i <= 6; $i++) {
            VillageKnowledge::factory()->verified($admin)->create([
                'slug' => "topik-desa-{$i}",
                'title' => "Topik Desa {$i}",
                'category' => 'Layanan Desa',
                'summary' => "RAHASIA_SUMMARY_INTERNAL_{$i}",
                'content' => "RAHASIA_CONTENT_LENGKAP_{$i}",
                'keywords' => ["rahasia_keyword_{$i}"],
                'updated_at' => now()->addMinutes($i),
            ]);
        }

        $deletedKnowledge = VillageKnowledge::factory()->create([
            'slug' => 'topik-terhapus',
            'title' => 'Topik Terhapus',
            'summary' => 'RAHASIA_SUMMARY_TERHAPUS',
            'content' => 'RAHASIA_CONTENT_TERHAPUS',
            'updated_at' => now()->addHours(1),
        ]);
        $deletedKnowledge->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertDontSee('RAHASIA_SUMMARY_INTERNAL');
        $response->assertDontSee('RAHASIA_CONTENT_LENGKAP');
        $response->assertDontSee('rahasia_keyword_');
        $response->assertDontSee('Topik Terhapus');

        $response->assertInertia(function (Assert $page): void {
            $page->has('recentKnowledges', 5)
                ->where('recentKnowledges.0.title', 'Topik Desa 6')
                ->missing('recentKnowledges.0.summary')
                ->missing('recentKnowledges.0.content')
                ->missing('recentKnowledges.0.keywords');

            $firstItem = $page->toArray()['props']['recentKnowledges'][0] ?? [];
            $this->assertSame(
                ['id', 'slug', 'title', 'category', 'is_verified', 'is_active', 'updated_at'],
                array_keys($firstItem),
            );
        });
    }

    public function test_admin_dashboard_returns_accurate_news_activity_and_umkm_stats_without_trashed_or_private_leaks(): void
    {
        $admin = User::factory()->admin()->create();

        // News: 2 published, 1 draft, 1 soft-deleted (must not be counted)
        News::factory()->count(2)->published()->create();
        News::factory()->draft()->create();
        $trashedNews = News::factory()->published()->create(['title' => 'Berita Terhapus QA']);
        $trashedNews->delete();

        // Activities: 3 published, 2 draft, 1 soft-deleted (must not be counted)
        VillageActivity::factory()->count(3)->published()->create();
        VillageActivity::factory()->count(2)->create([
            'publication_status' => VillageActivity::PUBLICATION_DRAFT,
        ]);
        $trashedActivity = VillageActivity::factory()->published()->create(['title' => 'Kegiatan Terhapus QA']);
        $trashedActivity->delete();

        // UMKM: 2 verified active, 1 pending confirmation, 1 inactive_or_invalid, 1 verified-but-inactive, 1 candidate, 1 trashed
        Umkm::factory()->count(2)->verified($admin)->create([
            'source_contact' => '081999888777',
            'confirmation_note' => 'CATATAN_RAHASIA_UMKM',
        ]);
        Umkm::factory()->pendingConfirmation()->create();
        Umkm::factory()->inactiveOrInvalid()->create();
        Umkm::factory()->verified($admin)->create(['is_active' => false]);
        Umkm::factory()->create(['verification_status' => UmkmVerificationStatus::Candidate]);
        $trashedUmkm = Umkm::factory()->verified($admin)->create(['name' => 'UMKM Terhapus QA']);
        $trashedUmkm->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertDontSee('Berita Terhapus QA')
            ->assertDontSee('Kegiatan Terhapus QA')
            ->assertDontSee('UMKM Terhapus QA')
            ->assertDontSee('081999888777')
            ->assertDontSee('CATATAN_RAHASIA_UMKM');

        $response->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/dashboard')
            ->where('newsStats.total', 3)
            ->where('newsStats.published', 2)
            ->where('newsStats.draft', 1)
            ->where('activityStats.total', 5)
            ->where('activityStats.published', 3)
            ->where('activityStats.draft', 2)
            ->where('umkmStats.total', 6)
            ->where('umkmStats.verified_active', 2)
            ->where('umkmStats.pending_confirmation', 1)
            ->where('umkmStats.inactive_or_invalid', 2)
            ->where('umkmStats.candidate', 1)
            ->has('recentNews', 3)
            ->has('recentActivities', 4)
            ->has('recentUmkms', 4)
            ->missing('recentUmkms.0.source_contact')
            ->missing('recentUmkms.0.confirmation_note')
        );
    }
}
