<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UmkmVerificationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillageActivity;
use App\Models\VillageKnowledge;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman overview dashboard admin dengan statistik aktual dari database.
     */
    public function __invoke(): Response
    {
        $userAggregate = User::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN role = ? THEN 1 ELSE 0 END), 0) as admin_count', [UserRole::Admin->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN role = ? THEN 1 ELSE 0 END), 0) as warga_count', [UserRole::Warga->value])
            ->first();

        $knowledgeAggregate = VillageKnowledge::withTrashed()
            ->selectRaw('COALESCE(SUM(CASE WHEN deleted_at IS NULL AND is_active = 1 THEN 1 ELSE 0 END), 0) as active_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN deleted_at IS NULL AND is_active = 1 AND is_verified = 1 THEN 1 ELSE 0 END), 0) as verified_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN deleted_at IS NULL AND is_active = 1 AND is_verified = 0 THEN 1 ELSE 0 END), 0) as unverified_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN deleted_at IS NULL AND is_active = 0 THEN 1 ELSE 0 END), 0) as inactive_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END), 0) as trashed_count')
            ->first();

        $newsAggregate = News::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as published_count', [News::STATUS_PUBLISHED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as draft_count', [News::STATUS_DRAFT])
            ->first();

        $activityAggregate = VillageActivity::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN publication_status = ? THEN 1 ELSE 0 END), 0) as published_count', [VillageActivity::PUBLICATION_PUBLISHED])
            ->selectRaw('COALESCE(SUM(CASE WHEN publication_status = ? THEN 1 ELSE 0 END), 0) as draft_count', [VillageActivity::PUBLICATION_DRAFT])
            ->first();

        $umkmAggregate = Umkm::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN verification_status = ? AND village_area_verified = 1 AND is_active = 1 THEN 1 ELSE 0 END), 0) as verified_active_count',
                [UmkmVerificationStatus::Verified->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END), 0) as pending_confirmation_count',
                [UmkmVerificationStatus::PendingConfirmation->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN verification_status = ? OR (verification_status = ? AND is_active = 0) THEN 1 ELSE 0 END), 0) as inactive_or_invalid_count',
                [UmkmVerificationStatus::InactiveOrInvalid->value, UmkmVerificationStatus::Verified->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END), 0) as candidate_count',
                [UmkmVerificationStatus::Candidate->value],
            )
            ->first();

        $recentNews = News::query()
            ->select(['id', 'slug', 'title', 'category', 'status', 'published_at', 'updated_at'])
            ->orderByDesc('published_at')
            ->latest('updated_at')
            ->latest('id')
            ->limit(4)
            ->get()
            ->map(static fn (News $item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->title,
                'category' => $item->category,
                'status' => $item->status,
                'date_label' => $item->published_at?->translatedFormat('j M Y') ?? 'Belum diatur',
                'updated_at' => $item->updated_at?->toISOString(),
            ])
            ->values()
            ->all();

        $recentActivities = VillageActivity::query()
            ->select(['id', 'slug', 'title', 'category', 'publication_status', 'activity_date', 'date_label', 'updated_at'])
            ->orderByDesc('activity_date')
            ->latest('updated_at')
            ->latest('id')
            ->limit(4)
            ->get()
            ->map(static fn (VillageActivity $item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->title,
                'category' => $item->category,
                'publication_status' => $item->publication_status,
                'time_status' => $item->resolveTimeStatus(),
                'date_label' => $item->date_label ?: ($item->activity_date?->translatedFormat('j M Y') ?? 'Belum diatur'),
                'updated_at' => $item->updated_at?->toISOString(),
            ])
            ->values()
            ->all();

        $recentUmkms = Umkm::query()
            ->select(['id', 'slug', 'name', 'category', 'verification_status', 'village_area_verified', 'is_active', 'updated_at'])
            ->latest('updated_at')
            ->latest('id')
            ->limit(4)
            ->get()
            ->map(static fn (Umkm $item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'name' => $item->name,
                'category' => $item->category,
                'verification_status' => $item->verification_status->value,
                'verification_label' => $item->verification_status->label(),
                'is_publicly_visible' => $item->isPubliclyVisible(),
                'is_active' => (bool) $item->is_active,
                'updated_at' => $item->updated_at?->toISOString(),
            ])
            ->values()
            ->all();

        $recentKnowledges = VillageKnowledge::query()
            ->select(['id', 'slug', 'title', 'category', 'is_verified', 'is_active', 'updated_at'])
            ->latest('updated_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(static fn (VillageKnowledge $item): array => [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $item->title,
                'category' => $item->category,
                'is_verified' => (bool) $item->is_verified,
                'is_active' => (bool) $item->is_active,
                'updated_at' => $item->updated_at?->toISOString(),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/dashboard', [
            'userStats' => [
                'total' => $this->toInt($userAggregate?->getAttribute('total')),
                'admin' => $this->toInt($userAggregate?->getAttribute('admin_count')),
                'warga' => $this->toInt($userAggregate?->getAttribute('warga_count')),
            ],
            'knowledgeStats' => [
                'active' => $this->toInt($knowledgeAggregate?->getAttribute('active_count')),
                'verified' => $this->toInt($knowledgeAggregate?->getAttribute('verified_count')),
                'unverified' => $this->toInt($knowledgeAggregate?->getAttribute('unverified_count')),
                'inactive' => $this->toInt($knowledgeAggregate?->getAttribute('inactive_count')),
                'trashed' => $this->toInt($knowledgeAggregate?->getAttribute('trashed_count')),
            ],
            'newsStats' => [
                'total' => $this->toInt($newsAggregate?->getAttribute('total')),
                'published' => $this->toInt($newsAggregate?->getAttribute('published_count')),
                'draft' => $this->toInt($newsAggregate?->getAttribute('draft_count')),
            ],
            'activityStats' => [
                'total' => $this->toInt($activityAggregate?->getAttribute('total')),
                'published' => $this->toInt($activityAggregate?->getAttribute('published_count')),
                'draft' => $this->toInt($activityAggregate?->getAttribute('draft_count')),
            ],
            'umkmStats' => [
                'total' => $this->toInt($umkmAggregate?->getAttribute('total')),
                'verified_active' => $this->toInt($umkmAggregate?->getAttribute('verified_active_count')),
                'pending_confirmation' => $this->toInt($umkmAggregate?->getAttribute('pending_confirmation_count')),
                'inactive_or_invalid' => $this->toInt($umkmAggregate?->getAttribute('inactive_or_invalid_count')),
                'candidate' => $this->toInt($umkmAggregate?->getAttribute('candidate_count')),
            ],
            'recentNews' => $recentNews,
            'recentActivities' => $recentActivities,
            'recentUmkms' => $recentUmkms,
            'recentKnowledges' => $recentKnowledges,
        ]);
    }

    private function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
