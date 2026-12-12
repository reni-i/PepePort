<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VillagePotential;

class VillagePotentialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, VillagePotential $villagePotential): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, VillagePotential $villagePotential): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function verify(User $user, VillagePotential $villagePotential): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, VillagePotential $villagePotential): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function restore(User $user, VillagePotential $villagePotential): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function forceDelete(User $user, VillagePotential $villagePotential): bool
    {
        return false;
    }
}
