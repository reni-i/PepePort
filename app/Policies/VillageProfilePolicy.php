<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VillageProfile;

class VillageProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, VillageProfile $villageProfile): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, VillageProfile $villageProfile): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function verify(User $user, VillageProfile $villageProfile): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, VillageProfile $villageProfile): bool
    {
        return false;
    }

    public function restore(User $user, VillageProfile $villageProfile): bool
    {
        return false;
    }

    public function forceDelete(User $user, VillageProfile $villageProfile): bool
    {
        return false;
    }
}
