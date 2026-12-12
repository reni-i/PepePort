<?php

namespace App\Observers;

use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicVillageProfileService;
use Illuminate\Database\Eloquent\Model;

/**
 * Menginvalidasi cache profil portal publik dan basis pengetahuan PepeBot
 * setiap kali model profil, perangkat desa, atau potensi desa berubah.
 */
class PublicVillageProfileObserver
{
    public function __construct(
        public PublicVillageProfileService $publicProfileService,
        public VillageKnowledgeRepository $knowledgeRepository,
    ) {}

    public function saved(Model $model): void
    {
        $this->publicProfileService->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function deleted(Model $model): void
    {
        $this->publicProfileService->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function restored(Model $model): void
    {
        $this->publicProfileService->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function forceDeleted(Model $model): void
    {
        $this->publicProfileService->clearCache();
        $this->knowledgeRepository->clearCache();
    }
}
