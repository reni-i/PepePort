<?php

namespace App\Observers;

use App\Models\VillageKnowledge;
use App\Services\PepeBot\VillageKnowledgeRepository;

class VillageKnowledgeObserver
{
    public function __construct(public VillageKnowledgeRepository $repository) {}

    /**
     * Handle the VillageKnowledge "saved" event.
     */
    public function saved(VillageKnowledge $villageKnowledge): void
    {
        $this->repository->clearCache();
    }

    /**
     * Handle the VillageKnowledge "deleted" event.
     */
    public function deleted(VillageKnowledge $villageKnowledge): void
    {
        $this->repository->clearCache();
    }

    /**
     * Handle the VillageKnowledge "restored" event.
     */
    public function restored(VillageKnowledge $villageKnowledge): void
    {
        $this->repository->clearCache();
    }

    /**
     * Handle the VillageKnowledge "force deleted" event.
     */
    public function forceDeleted(VillageKnowledge $villageKnowledge): void
    {
        $this->repository->clearCache();
    }
}
