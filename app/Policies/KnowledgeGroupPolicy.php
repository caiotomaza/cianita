<?php

namespace App\Policies;

use App\Models\KnowledgeGroup;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;

class KnowledgeGroupPolicy
{
    public function create(User $user): bool
    {
        return $user->activeNow();
    }

    public function view(User $user, KnowledgeGroup $group): Response
    {
        $role = DB::table('group_memberships')->where('group_id', $group->id)
            ->where('user_id', $user->id)->where('membership_active', true)->value('role');

        return $user->activeNow() && in_array($role, ['owner', 'manager', 'member'], true)
            && ($group->archived_at === null || $role === 'owner')
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
