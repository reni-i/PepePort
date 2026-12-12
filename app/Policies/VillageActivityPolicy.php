<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VillageActivity;

class VillageActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, VillageActivity $villageActivity): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, VillageActivity $villageActivity): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, VillageActivity $villageActivity): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, VillageActivity $villageActivity): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, VillageActivity $villageActivity): bool
    {
        return $user->isAdmin();
    }
}
