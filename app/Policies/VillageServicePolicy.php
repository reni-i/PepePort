<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VillageService;

class VillageServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VillageService $villageService): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, VillageService $villageService): bool
    {
        return $user->isAdmin();
    }

    public function verify(User $user, VillageService $villageService): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, VillageService $villageService): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, VillageService $villageService): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, VillageService $villageService): bool
    {
        return false;
    }
}
