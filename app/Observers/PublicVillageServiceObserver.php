<?php

namespace App\Observers;

use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicVillageServiceProvider;
use Illuminate\Database\Eloquent\Model;

/**
 * Menginvalidasi cache layanan publik dan basis pengetahuan PepeBot setiap kali data
 * VillageService atau VillageServiceSubService dibuat, diperbarui, dihapus, atau dipulihkan.
 */
class PublicVillageServiceObserver
{
    public function __construct(
        public PublicVillageServiceProvider $publicServiceProvider,
        public VillageKnowledgeRepository $knowledgeRepository,
    ) {}

    public function saved(Model $model): void
    {
        $this->publicServiceProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function deleted(Model $model): void
    {
        $this->publicServiceProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function restored(Model $model): void
    {
        $this->publicServiceProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function forceDeleted(Model $model): void
    {
        $this->publicServiceProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }
}
