<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function administer(User $actor): bool
    {
        return $actor->activeNow() && User::query()->whereKey($actor->getKey())->where('is_instance_admin', true)->exists();
    }
}
