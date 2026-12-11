<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;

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
        return AccessResolver::allows($user, $vault->id, 'read');
    }

    public function update(User $user, Vault $vault): bool
    {
        return AccessResolver::allows($user, $vault->id, 'write');
    }

    public function transfer(User $user, Vault $vault): bool
    {
        return AccessResolver::allows($user, $vault->id, 'transfer');
    }

    public function delete(User $user, Vault $vault): bool
    {
        return AccessResolver::allows($user, $vault->id, 'delete-vault');
    }
}
