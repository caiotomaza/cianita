<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vault;
use App\Support\VaultMembership;

class VaultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activeNow();
    }

    public function create(User $user): bool
    {
        return $user->activeNow();
    }

    public function view(User $user, Vault $vault): bool
    {
        return $user->activeNow() && ($vault->owner_id === $user->getKey()
            || $vault->members()->whereKey($user->getKey())->wherePivotIn('role', VaultMembership::rolesFor('view'))->exists());
    }

    public function update(User $user, Vault $vault): bool
    {
        return $user->activeNow() && ($vault->owner_id === $user->getKey()
            || $vault->members()->whereKey($user->getKey())->wherePivotIn('role', VaultMembership::rolesFor('update'))->exists());
    }

    public function transfer(User $user, Vault $vault): bool
    {
        return $user->activeNow() && $vault->owner_id === $user->getKey();
    }

    public function delete(User $user, Vault $vault): bool
    {
        return $user->activeNow() && $vault->owner_id === $user->getKey();
    }
}
