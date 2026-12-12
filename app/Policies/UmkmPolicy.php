<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Umkm;
use App\Models\User;

class UmkmPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function view(User $user, Umkm $umkm): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Umkm $umkm): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function verify(User $user, Umkm $umkm): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, Umkm $umkm): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function restore(User $user, Umkm $umkm): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function forceDelete(User $user, Umkm $umkm): bool
    {
        return false;
    }
}
