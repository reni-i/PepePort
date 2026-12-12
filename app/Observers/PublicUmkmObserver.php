<?php

namespace App\Observers;

use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicUmkmProvider;
use Illuminate\Database\Eloquent\Model;

/**
 * Menginvalidasi cache katalog publik UMKM dan basis pengetahuan PepeBot
 * setiap kali entri UMKM dibuat, diperbarui, dihapus, atau dipulihkan.
 */
class PublicUmkmObserver
{
    public function __construct(
        public PublicUmkmProvider $publicUmkmProvider,
        public VillageKnowledgeRepository $knowledgeRepository,
    ) {}

    public function saved(Model $model): void
    {
        $this->publicUmkmProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function deleted(Model $model): void
    {
        $this->publicUmkmProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function restored(Model $model): void
    {
        $this->publicUmkmProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }

    public function forceDeleted(Model $model): void
    {
        $this->publicUmkmProvider->clearCache();
        $this->knowledgeRepository->clearCache();
    }
}
