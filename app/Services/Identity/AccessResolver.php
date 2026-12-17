<?php

namespace App\Services\Identity;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\FolderNames;
use App\Support\Experimental\Access\AclCandidate;
use App\Support\VaultMembership;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Fonte única de capacidades; snapshots jamais aceitos do cliente. */
final class AccessResolver
{
    public static function serialize(): void
    {
        abort_unless(DB::transactionLevel() > 0, 503);
        if (DB::getDriverName() === 'pgsql') {
            DB::select('SELECT pg_advisory_xact_lock(2147439121)');
        }
    }

    /** Escopos autorizados, raiz separada de pastas. Sem dados de ancestrais na resposta. */
    public static function snapshot(User $actor, int $vaultId): ?array
    {
        if (! $actor->is_active || $vaultId < 1) {
            return null;
        }
        $row = DB::table('vaults as v')->crossJoin('users as u')
            ->leftJoin('vault_user as m', function ($join): void {
                $join->on('m.vault_id', '=', 'v.id')->on('m.user_id', '=', 'u.id');
            })
            ->where('v.id', $vaultId)->whereNull('v.deleted_at')->where('u.id', $actor->id)
            ->where('u.is_active', true)->where('u.credential_epoch', $actor->credential_epoch)
            ->first(['v.owner_id', 'v.name', 'm.role']);
        if ($row === null) {
            return null;
        }
        $owner = (int) $row->owner_id;
        $role = in_array($row->role, VaultMembership::rolesFor('view'), true) ? $row->role : null;
        $grants = $role === null ? [] : [[
            'vault_id' => $vaultId, 'folder_id' => null, 'principal_type' => 'user',
            'principal_id' => $actor->id, 'role' => $role, 'delegated' => [],
        ]];
        $groups = DB::table('group_memberships as m')->join('knowledge_groups as g', 'g.id', '=', 'm.group_id')
            ->where('m.user_id', $actor->id)->where('m.membership_active', true)->whereNull('g.archived_at')
            ->pluck('m.group_id')->map(fn ($id): int => (int) $id)->all();
        $explicit = DB::table('acl_grants')->where('vault_id', $vaultId)->whereNull('revoked_at')
            ->where(fn ($q) => $q->where('user_id', $actor->id)->orWhereIn('group_id', $groups))->get();
        foreach ($explicit as $grant) {
            if (! GrantService::validDelegation($grant)) {
                continue;
            }
            if (($grant->user_id === null) === ($grant->group_id === null)) {
                return null;
            }
            $delegated = [];
            foreach (['import', 'export', 'share'] as $ability) {
                if ($grant->{'allow_'.$ability}) {
                    $delegated[] = $ability;
                }
            }
            $grants[] = ['vault_id' => $vaultId, 'folder_id' => $grant->folder_id === null ? null : (int) $grant->folder_id,
                'principal_type' => $grant->user_id === null ? 'group' : 'user',
                'principal_id' => (int) ($grant->user_id ?? $grant->group_id), 'role' => $grant->role, 'delegated' => $delegated];
        }
        if ($owner !== $actor->id && $grants === []) {
            return null;
        }
        $folders = DB::table('folders')->where('vault_id', $vaultId)->orderBy('id')->limit(FolderNames::MAX_NODES + 1)->get()
            ->map(fn ($f): array => ['id' => (int) $f->id, 'vault_id' => (int) $f->vault_id,
                'parent_id' => $f->parent_id === null ? null : (int) $f->parent_id, 'name' => $f->name,
                'archived' => $f->archived_at !== null])->all();
        if (FolderNames::paths($vaultId, $folders) === null) {
            return null;
        }
        $indexed = array_column($folders, null, 'id');
        foreach ($grants as $grant) {
            if ($grant['folder_id'] !== null && ! isset($indexed[$grant['folder_id']])) {
                return null;
            }
        }
        $root = AclCandidate::resolve($vaultId, $owner, $actor->id, true, null, [], $groups, $grants);
        if ($root === null) {
            return null;
        }
        $scopes = [];
        foreach ($folders as $folder) {
            $chain = [];
            $cursor = $folder;
            while ($cursor !== null) {
                $chain[] = $cursor;
                $cursor = $cursor['parent_id'] === null ? null : $indexed[$cursor['parent_id']];
            }
            // Arquivadas são visíveis só pelo acesso global já existente,
            // sem reativar concessões da subárvore arquivada.
            $active = ! in_array(true, array_column($chain, 'archived'), true);
            $caps = $active ? AclCandidate::resolve($vaultId, $owner, $actor->id, true, $folder['id'], array_reverse($chain), $groups, $grants) : $root;
            if ($caps === null) {
                return null;
            }
            $scopes[$folder['id']] = $caps;
        }
        $rootRead = in_array('read', $root, true);
        $partial = ! $rootRead && self::hasCapability($scopes, 'read');
        if (! $rootRead && ! $partial) {
            return null;
        }
        $edit = in_array('write', $root, true);
        $legacy = VaultMembership::visibleAccess($owner, $actor->id, $role);
        $descriptor = $owner === $actor->id ? $legacy : [
            'access_origin' => $partial ? 'subtree' : ($explicit->isEmpty() ? 'direct' : 'grant'),
            'access_role' => $edit ? 'editor' : 'viewer',
            'can_edit' => $edit,
        ];

        return ['owner_id' => $rootRead ? $owner : null, 'name' => $rootRead ? $row->name : 'Pastas compartilhadas',
            'descriptor' => $descriptor, 'capabilities' => $root, 'scopes' => $scopes, 'partial' => $partial];
    }

    public static function current(User $actor, int $vaultId): ?array
    {
        $snapshot = self::snapshot($actor, $vaultId);

        return $snapshot !== null && ! $snapshot['partial'] ? $snapshot : null;
    }

    public static function allows(User $actor, int $vaultId, string $capability, ?int $folderId = null): bool
    {
        return self::scopeAllows(self::snapshot($actor, $vaultId), $capability, $folderId);
    }

    public static function scopeAllows(?array $snapshot, string $capability, ?int $folderId): bool
    {
        return in_array($capability, $folderId === null ? ($snapshot['capabilities'] ?? []) : ($snapshot['scopes'][$folderId] ?? []), true);
    }

    private static function hasCapability(array $scopes, string $capability): bool
    {
        foreach ($scopes as $caps) {
            if (in_array($capability, $caps, true)) {
                return true;
            }
        }

        return false;
    }

    public static function any(?array $snapshot, string $capability): bool
    {
        return self::scopeAllows($snapshot, $capability, null) || self::hasCapability($snapshot['scopes'] ?? [], $capability);
    }

    /** Filtrar no SQL antes de obter títulos, conteúdo, contagens ou paginação. */
    public static function filterNotes(Builder $query, array $snapshot, string $capability): Builder
    {
        $ids = [];
        foreach ($snapshot['scopes'] as $id => $caps) {
            if (in_array($capability, $caps, true)) {
                $ids[] = $id;
            }
        }

        return $query->where(function (Builder $q) use ($snapshot, $capability, $ids): void {
            $q->whereIn('folder_id', $ids);
            if (self::scopeAllows($snapshot, $capability, null)) {
                $q->orWhereNull('folder_id');
            }
        });
    }

    public static function visibleVaults(Builder $query, User $actor, bool $partial = false): Builder
    {
        if (! $actor->activeNow()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($actor, $partial): void {
            $query->where('owner_id', $actor->id)
                ->orWhereHas('members', fn (Builder $members) => $members->whereKey($actor->id)
                    ->whereIn('vault_user.role', VaultMembership::rolesFor('view')))
                ->orWhereExists(function ($q) use ($actor, $partial): void {
                    $q->selectRaw('1')->from('acl_grants as a')->whereColumn('a.vault_id', 'vaults.id')->whereNull('a.revoked_at');
                    if (! $partial) {
                        $q->whereNull('a.folder_id');
                    }
                    $q->where(function ($q) use ($actor): void {
                        $q->where('a.user_id', $actor->id)->orWhereExists(function ($q) use ($actor): void {
                            $q->selectRaw('1')->from('group_memberships as m')->join('knowledge_groups as g', 'g.id', '=', 'm.group_id')
                                ->whereColumn('m.group_id', 'a.group_id')->where('m.user_id', $actor->id)
                                ->where('m.membership_active', true)->whereNull('g.archived_at');
                        });
                    });
                });
        })->whereExists(function ($query) use ($actor): void {
            $query->selectRaw('1')->from('users as active_actor')
                ->where('active_actor.id', $actor->id)->where('active_actor.is_active', true)
                ->where('active_actor.credential_epoch', $actor->credential_epoch);
        });
    }

    /** Ordem: identidade global, cofre, conta, objeto. */
    public static function lock(User $actor, int $vaultId, string $capability, bool $anyScope = false, ?int $folderId = null): Vault
    {
        self::serialize();
        $vault = Vault::query()->whereKey($vaultId)->lockForUpdate()->first();
        abort_if($vault === null, 403);
        $fresh = User::query()->whereKey($actor->id)->lockForUpdate()->first();
        abort_unless($fresh?->is_active && $fresh->credential_epoch === $actor->credential_epoch, 403);
        $snapshot = self::snapshot($fresh, $vaultId);
        abort_unless($anyScope ? self::any($snapshot, $capability) : self::scopeAllows($snapshot, $capability, $folderId), 403);

        return $vault;
    }

    public static function withVault(User $actor, int $vaultId, string $capability, Closure $operation, bool $anyScope = false): mixed
    {
        return DB::transaction(fn () => $operation(self::lock($actor, $vaultId, $capability, $anyScope)));
    }

    public static function noteAllows(User $actor, Note $note, string $capability): bool
    {
        return self::allows($actor, $note->vault_id, $capability, $note->folder_id);
    }
}
