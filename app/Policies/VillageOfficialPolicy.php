<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VillageOfficial;

class VillageOfficialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, VillageOfficial $villageOfficial): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, VillageOfficial $villageOfficial): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function verify(User $user, VillageOfficial $villageOfficial): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, VillageOfficial $villageOfficial): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function restore(User $user, VillageOfficial $villageOfficial): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function forceDelete(User $user, VillageOfficial $villageOfficial): bool
    {
        return false;
    }
}
