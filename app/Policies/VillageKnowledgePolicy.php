<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VillageKnowledge;

class VillageKnowledgePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return $user->isAdmin();
    }

    public function verify(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, VillageKnowledge $villageKnowledge): bool
    {
        return false;
    }
}
