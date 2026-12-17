<?php

namespace App\Services\Identity;

use App\Models\KnowledgeGroup;
use App\Models\User;
use App\Models\Vault;
use App\Support\Experimental\Access\GroupGovernance;
use Closure;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class GroupService
{
    private const INVITATION_DAYS = 7;

    public function create(User $actor, string $name): int
    {
        return $this->transaction($actor, function (User $fresh) use ($name): int {
            Gate::forUser($fresh)->authorize('create', KnowledgeGroup::class);
            $group = KnowledgeGroup::query()->create(['name' => $name]);
            DB::table('collective_spaces')->insert(['group_id' => $group->id]);
            $this->membership($group->id, $fresh->id, 'owner', true);
            $this->event($group->id, $fresh->id, 'create');

            return $group->id;
        });
    }

    public function overview(User $actor): array
    {
        return $this->transaction($actor, function (User $fresh): array {
            $groups = DB::table('knowledge_groups as g')->join('group_memberships as m', 'm.group_id', '=', 'g.id')
                ->where('m.user_id', $fresh->id)->where('m.membership_active', true)
                ->where(fn ($query) => $query->whereNull('g.archived_at')->orWhere('m.role', 'owner'))
                ->orderBy('g.name')->get(['g.id', 'g.name', 'g.archived_at', 'm.role']);
            // A caixa de entrada revela somente o convite individual, não a lista de membros ou cofres.
            $invitations = DB::table('group_invitations as i')->join('knowledge_groups as g', 'g.id', '=', 'i.group_id')
                ->where('i.recipient_id', $fresh->id)->where('i.state', 'pending')->where('i.expires_at', '>', now())
                ->whereNull('g.archived_at')->orderBy('i.expires_at')
                ->get(['i.id', 'i.group_id', 'g.name', 'i.expires_at']);

            $this->decorateGroups($groups);
            $adminGroups = [];
            if ($fresh->is_instance_admin) {
                // Visibilidade administrativa não é vínculo e não altera a ACL de conteúdo.
                $adminGroups = DB::table('knowledge_groups')->orderBy('name')->get(['id', 'name', 'archived_at']);
                $this->decorateGroups($adminGroups);
                Log::notice('group-directory-inspection', ['actor_id' => $fresh->id]);
            }

            return ['data' => $groups, 'invitations' => $invitations, 'admin_data' => $adminGroups];
        });
    }

    public function details(User $actor, int $groupId, bool $inspection = false): array
    {
        return $this->transaction($actor, function (User $fresh) use ($groupId, $inspection): array {
            $group = KnowledgeGroup::query()->whereKey($groupId)->firstOrFail();
            if ($inspection) {
                abort_unless($fresh->is_instance_admin, 404);
                $this->event($groupId, $fresh->id, 'admin-inspect');
            } else {
                Gate::forUser($fresh)->authorize('view', $group);
            }
            $role = $inspection ? 'observer' : $this->role($groupId, $fresh->id);
            $members = DB::table('group_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.group_id', $groupId)->where('m.membership_active', true)->where('u.is_active', true)
                ->orderBy('u.name')->get(['m.user_id', 'u.name', 'm.role', 'm.co_admin']);
            foreach ($members as $member) {
                $member->has_avatar = ProfileAvatar::exists($member->user_id);
            }
            // A associação de espaço jamais participa do cálculo de autorização de conteúdo.
            $vaults = $inspection ? collect() : Vault::query()->visibleTo($fresh)->where('collective_space_id', $groupId)
                ->orderBy('id')->lockForUpdate()->get(['id', 'name'])->filter(fn (Vault $vault) => AccessResolver::current($fresh, $vault->id) !== null)->sortBy('name')->values();
            $invitations = [];
            $available = [];
            $events = [];
            $coAdmin = ! $inspection && $this->coAdmin($groupId, $fresh->id);
            if ($role === 'owner' || $coAdmin) {
                $invitations = DB::table('group_invitations')->where('group_id', $groupId)->orderByDesc('created_at')->orderByDesc('id')
                    ->limit(100)->get(['id', 'recipient_id', 'state', 'expires_at', 'resolved_at'])
                    ->map(function (stdClass $invitation): stdClass {
                        if ($invitation->state === 'pending' && new DateTimeImmutable($invitation->expires_at) <= now()->toImmutable()) {
                            $invitation->state = 'expired';
                        }

                        return $invitation;
                    });
                $available = Vault::query()->where('owner_id', $fresh->id)->whereNull('collective_space_id')
                    ->orderBy('name')->get(['id', 'name']);
                $events = DB::table('group_events')->where('group_id', $groupId)->where('action', '<>', 'admin-inspect')->orderByDesc('id')->limit(20)
                    ->get(['actor_id', 'target_id', 'action', 'created_at']);
            }

            return ['id' => $group->id, 'name' => $group->name, 'archived' => $group->archived_at !== null,
                'role' => $role, 'co_admin' => $coAdmin, 'inspection' => $inspection, 'members' => $members, 'invitations' => $invitations, 'vaults' => $vaults,
                'available_vaults' => $available, 'events' => $events];
        });
    }

    private function decorateGroups(iterable $groups): void
    {
        foreach ($groups as $group) {
            $query = DB::table('group_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.group_id', $group->id)->where('m.membership_active', true)->where('u.is_active', true);
            $group->member_count = (clone $query)->count();
            $group->owner_name = (clone $query)->where('m.role', 'owner')->value('u.name');
            $group->members = $query->orderBy('u.name')->limit(5)->get(['m.user_id', 'u.name']);
            foreach ($group->members as $member) {
                $member->has_avatar = ProfileAvatar::exists($member->user_id);
            }
        }
    }

    public function memberAvatar(User $actor, int $groupId, int $accountId): ?string
    {
        return $this->transaction($actor, function (User $fresh) use ($groupId, $accountId): ?string {
            $group = KnowledgeGroup::query()->whereKey($groupId)->firstOrFail();
            if (! $fresh->is_instance_admin) {
                Gate::forUser($fresh)->authorize('view', $group);
            }
            abort_unless(DB::table('group_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.group_id', $groupId)->where('m.user_id', $accountId)
                ->where('m.membership_active', true)->where('u.is_active', true)->exists(), 404);
            if ($fresh->is_instance_admin && $this->role($groupId, $fresh->id) === null) {
                Log::notice('group-avatar-inspection', ['actor_id' => $fresh->id, 'group_id' => $groupId, 'target_id' => $accountId]);
            }

            return ProfileAvatar::read($accountId);
        });
    }

    public function action(User $actor, int $groupId, string $action, array $data): void
    {
        $expired = $this->transaction($actor, function (User $fresh) use ($groupId, $action, $data): bool {
            $group = KnowledgeGroup::query()->whereKey($groupId)->lockForUpdate()->firstOrFail();
            if ($action === 'respond') {
                return $this->respond($group, $fresh, $data['invitation_id'], $data['decision']);
            }
            Gate::forUser($fresh)->authorize('view', $group);
            $role = $this->role($groupId, $fresh->id);
            if ($action === 'restore') {
                abort_unless($role === 'owner' && $group->archived_at !== null, 409);
                $group->archived_at = null;
                $group->save();
                $this->event($groupId, $fresh->id, 'restore');

                return false;
            }
            abort_if($group->archived_at !== null, 409, 'Grupo arquivado.');
            if (in_array($action, ['remove', 'leave', 'change-role', 'transfer'], true)) {
                $target = $action === 'leave' ? $fresh->id : (int) $data['target_id'];
                $this->changeMembership($group, $fresh, $target, $action, $data);

                return false;
            }
            if ($action === 'rename') {
                abort_unless(in_array($role, ['owner', 'manager'], true), 403);
                $group->update(['name' => $data['name']]);
                $this->event($groupId, $fresh->id, 'rename');

                return false;
            }
            abort_unless($role === 'owner' || ($this->coAdmin($groupId, $fresh->id)
                && in_array($action, ['invite', 'revoke-invite', 'associate'], true)), 403);
            switch ($action) {
                case 'archive':
                    $this->revokeInvitations($groupId, $fresh->id);
                    DB::table('acl_grants')->where('group_id', $groupId)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
                    $group->archived_at = now();
                    $group->save();
                    $this->event($groupId, $fresh->id, 'archive');
                    break;
                case 'invite':
                    $this->invite($groupId, $fresh, $data['email']);
                    break;
                case 'revoke-invite':
                    $invitation = DB::table('group_invitations')->where('group_id', $groupId)
                        ->where('id', $data['invitation_id'])->lockForUpdate()->first();
                    abort_if($invitation === null, 404);
                    abort_unless($invitation->state === 'pending', 409);
                    $this->resolve($invitation, $fresh->id, 'revoke');
                    break;
                case 'associate':
                    $vault = Vault::query()->whereKey((int) $data['vault_id'])->where('owner_id', $fresh->id)
                        ->whereNull('collective_space_id')->lockForUpdate()->firstOrFail();
                    abort_unless(DB::table('collective_spaces')->where('group_id', $groupId)->exists(), 409);
                    $vault->collective_space_id = $groupId;
                    $vault->save();
                    $this->event($groupId, $fresh->id, 'associate');
                    break;
                default:
                    abort(404);
            }

            return false;
        });
        // A expiração é persistida antes de devolver conflito, sem rollback da resolução.
        abort_if($expired, 409, 'Convite expirado.');
    }

    public function moveMember(User $actor, int $from, int $to, int $account): void
    {
        $this->transaction($actor, function (User $fresh) use ($from, $to, $account): void {
            abort_unless($fresh->is_instance_admin && ! $fresh->password_required, 403);
            abort_if($from === $to || $this->role($from, $account) === null || $this->role($to, $account) !== null,
                409, 'Os vínculos mudaram. Atualize a lista de contas.');
            $this->administer($fresh, $from, ['user_id' => $account, 'role' => 'remove']);
            $this->administer($fresh, $to, ['user_id' => $account, 'role' => 'member']);
        });
    }

    public function administer(User $actor, int $groupId, array $data): void
    {
        $this->transaction($actor, function (User $fresh) use ($groupId, $data): void {
            abort_unless($fresh->is_instance_admin && ! $fresh->password_required, 403);
            $group = KnowledgeGroup::query()->lockForUpdate()->findOrFail($groupId);
            abort_if($group->archived_at, 409, 'Restaure o grupo antes de editar.');
            if (isset($data['name'])) {
                $group->update(['name' => $data['name']]);
                $this->event($groupId, $fresh->id, 'admin-rename');

                return;
            }
            $target = (int) $data['user_id'];
            $role = $data['role'];
            User::query()->where('is_active', true)->lockForUpdate()->findOrFail($target);
            $members = DB::table('group_memberships')->where('group_id', $groupId)->where('membership_active', true);
            $owner = (int) (clone $members)->where('role', 'owner')->value('user_id');
            $old = $this->role($groupId, $target);
            abort_if(! $owner || (! $old && in_array($role, ['remove', 'transfer'], true)), 409, 'Atualize a lista de membros.');
            if ($target === $owner) {
                abort_if($role === 'transfer' || $role === 'admin', 409, 'A conta já administra o grupo.');
                $successor = (clone $members)->where('co_admin', true)->where('user_id', '<>', $owner)->orderBy('user_id')->value('user_id');
                abort_unless($successor, 409, 'Escolha outro administrador antes de remover o último.');
                $this->revokeInvitations($groupId, $fresh->id);
                $this->membership($groupId, $owner, 'member', $role !== 'remove');
                $this->membership($groupId, $successor, 'owner', true);
                $this->event($groupId, $fresh->id, 'succession', $successor);
            } elseif ($role === 'transfer') {
                $this->revokeInvitations($groupId, $fresh->id);
                $this->membership($groupId, $owner, 'member', true);
                $this->membership($groupId, $target, 'owner', true);
            } else {
                $this->membership($groupId, $target, $role === 'admin' ? 'manager' : 'member', $role !== 'remove', $role === 'admin');
                foreach (DB::table('group_invitations')->where('group_id', $groupId)->where('state', 'pending')
                    ->where(fn ($q) => $q->where('recipient_id', $target)->orWhere('sender_id', $target))->get() as $invitation) {
                    $this->resolve($invitation, $fresh->id, 'revoke');
                }
            }
            $this->event($groupId, $fresh->id, 'admin-'.$role, $target);
        });
    }

    private function coAdmin(int $groupId, int $userId): bool
    {
        return DB::table('group_memberships')->where('group_id', $groupId)->where('user_id', $userId)
            ->where('membership_active', true)->where('co_admin', true)->exists();
    }

    private function transaction(User $actor, Closure $operation): mixed
    {
        return DB::transaction(function () use ($actor, $operation): mixed {
            // Compartilhado com AccountService: nenhuma desativação concorre com sucessão ou aceite.
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(2147439121)');
            }
            $fresh = User::query()->whereKey($actor->id)->first();
            abort_unless($fresh?->is_active && $fresh->credential_epoch === $actor->credential_epoch, 403);

            return $operation($fresh);
        });
    }

    private function role(int $groupId, int $userId): ?string
    {
        return DB::table('group_memberships')->where('group_id', $groupId)->where('user_id', $userId)
            ->where('membership_active', true)->value('role');
    }

    private function membership(int $groupId, int $userId, string $role, bool $active, bool $coAdmin = false): void
    {
        if (! $active) {
            // Não reativar concessões emitidas durante um vínculo anterior.
            $parents = DB::table('acl_grants')->where('group_id', $groupId)->pluck('id');
            DB::table('acl_grants')->where('issuer_id', $userId)->whereIn('delegated_from_id', $parents)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
        $key = ['group_id' => $groupId, 'user_id' => $userId];
        $values = ['role' => $role, 'co_admin' => $coAdmin, 'membership_active' => $active, 'updated_at' => now()];
        if (DB::table('group_memberships')->where($key)->exists()) {
            DB::table('group_memberships')->where($key)->update($values);
        } else {
            DB::table('group_memberships')->insert($key + $values + ['created_at' => now()]);
        }
    }

    private function changeMembership(KnowledgeGroup $group, User $actor, int $target, string $action, array $data): void
    {
        $snapshot = DB::table('group_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.group_id', $group->id)->orderBy('m.user_id')
            ->get(['m.group_id', 'm.user_id', 'm.role', 'm.membership_active', 'u.is_active as account_active'])
            ->map(fn (stdClass $row): array => [
                'group_id' => (int) $row->group_id,
                'user_id' => (int) $row->user_id,
                'role' => $row->role,
                'membership_active' => (bool) $row->membership_active,
                'account_active' => (bool) $row->account_active,
            ])->all();
        $newRole = $data['role'] ?? null;
        if ($action === 'remove' && $this->coAdmin($group->id, $actor->id)) {
            abort_if($target === $actor->id || $this->coAdmin($group->id, $target) || $this->role($group->id, $target) === 'owner', 403);
        } else {
            abort_unless(GroupGovernance::membershipChangeCandidate($group->id, true, $snapshot, $actor->id, $target, $action, $newRole), 403);
        }
        $old = $this->role($group->id, $target);
        abort_if($old === null, 409, 'Vínculo não está ativo.');
        if ($action === 'transfer') {
            if (! Hash::check($data['password'], $actor->password)) {
                throw ValidationException::withMessages(['password' => 'Credenciais inválidas.']);
            }
            $this->revokeInvitations($group->id, $actor->id);
            $this->membership($group->id, $actor->id, 'member', true);
            $this->membership($group->id, $target, 'owner', true);
        } elseif ($action === 'change-role') {
            $this->membership($group->id, $target, $newRole, true);
        } else {
            $this->membership($group->id, $target, $old, false);
        }
        $this->event($group->id, $actor->id, $action, $target);
    }

    private function invite(int $groupId, User $actor, string $email): void
    {
        $recipient = User::query()->whereRaw('lower(trim(email)) = ?', [AccountService::email($email)])
            ->where('is_active', true)->first();
        if ($recipient === null || $recipient->id === $actor->id || $this->role($groupId, $recipient->id) !== null) {
            throw ValidationException::withMessages(['email' => 'Destinatário não elegível para convite.']);
        }
        $prior = DB::table('group_invitations')->where('group_id', $groupId)->where('recipient_id', $recipient->id)
            ->where('state', 'pending')->lockForUpdate()->first();
        if ($prior !== null) {
            abort_if(new DateTimeImmutable($prior->expires_at) > now()->toImmutable(), 409, 'Convite pendente.');
            $this->resolve($prior, $actor->id, 'expire');
        }
        $id = (string) Str::uuid();
        DB::table('group_invitations')->insert(['id' => $id, 'group_id' => $groupId, 'sender_id' => $actor->id,
            'recipient_id' => $recipient->id, 'state' => 'pending', 'expires_at' => now()->addDays(self::INVITATION_DAYS),
            'created_at' => now(), 'updated_at' => now()]);
        $this->event($groupId, $actor->id, 'invite', $recipient->id, $id);
    }

    private function respond(KnowledgeGroup $group, User $actor, string $id, string $decision): bool
    {
        $invitation = DB::table('group_invitations')->where('group_id', $group->id)->where('id', $id)
            ->where('recipient_id', $actor->id)->lockForUpdate()->first();
        abort_if($invitation === null, 404);
        abort_unless($invitation->state === 'pending' && $group->archived_at === null, 409);
        $expiry = new DateTimeImmutable($invitation->expires_at);
        $now = now()->toImmutable();
        if ($now >= $expiry) {
            $this->resolve($invitation, $actor->id, 'expire', $now);

            return true;
        }
        abort_unless(GroupGovernance::responseCandidate($group->id, $invitation->group_id, $actor->id,
            $invitation->recipient_id, true, true, $invitation->state, $decision, $expiry, $now) !== null, 403);
        abort_unless($this->role($group->id, $invitation->sender_id) === 'owner' || $this->coAdmin($group->id, $invitation->sender_id), 409);
        abort_if($this->role($group->id, $actor->id) !== null, 409);
        if ($decision === 'accept') {
            $this->membership($group->id, $actor->id, 'member', true);
        }
        $this->resolve($invitation, $actor->id, $decision, $now);

        return false;
    }

    private function resolve(stdClass $invitation, int $actorId, string $action, ?DateTimeImmutable $now = null): void
    {
        $expiry = new DateTimeImmutable($invitation->expires_at);
        $now ??= now()->toImmutable();
        if ($now >= $expiry) {
            $action = 'expire';
        }
        $state = GroupGovernance::nextInvitationState($invitation->state, $action, $expiry, $now);
        abort_if($state === null, 409);
        $updated = DB::table('group_invitations')->where('id', $invitation->id)->where('state', 'pending')
            ->update(['state' => $state, 'resolved_at' => $now, 'updated_at' => $now]);
        abort_unless($updated === 1, 409);
        $this->event($invitation->group_id, $actorId, 'invite-'.$state, $invitation->recipient_id, $invitation->id);
    }

    private function revokeInvitations(int $groupId, int $actorId): void
    {
        foreach (DB::table('group_invitations')->where('group_id', $groupId)->where('state', 'pending')->orderBy('id')->lockForUpdate()->get() as $invitation) {
            $this->resolve($invitation, $actorId, 'revoke');
        }
    }

    /** Chamado somente na transação de desativação, sob o mesmo lock de identidade. */
    public function revokeAccount(int $userId, int $actorId): void
    {
        abort_unless(DB::transactionLevel() > 0, 409);
        abort_if(DB::table('group_memberships')->where('user_id', $userId)->where('role', 'owner')->where('membership_active', true)->exists(),
            409, 'Transfira a titularidade dos grupos antes de desativar a conta.');
        $memberships = DB::table('group_memberships')->where('user_id', $userId)->where('membership_active', true)->orderBy('group_id')->lockForUpdate()->get();
        foreach ($memberships as $member) {
            $this->membership($member->group_id, $userId, $member->role, false);
            $this->event($member->group_id, $actorId, 'account-deactivated', $userId);
        }
        $invitations = DB::table('group_invitations')->where('state', 'pending')
            ->where(fn ($query) => $query->where('recipient_id', $userId)->orWhere('sender_id', $userId))
            ->orderBy('group_id')->orderBy('id')->lockForUpdate()->get();
        foreach ($invitations as $invitation) {
            $this->resolve($invitation, $actorId, 'revoke');
        }
    }

    private function event(int $groupId, int $actorId, string $action, ?int $targetId = null, ?string $invitationId = null): void
    {
        DB::table('group_events')->insert(['group_id' => $groupId, 'actor_id' => $actorId, 'target_id' => $targetId,
            'invitation_id' => $invitationId, 'action' => $action, 'created_at' => now()]);
    }
}
