<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Concessões explícitas; um único grant delegante, nunca a união de capacidades. */
final class GrantService
{
    public function issue(User $actor, int $vaultId, ?int $folderId, ?int $userId, ?int $groupId, string $role, array $delegated = []): int
    {
        return DB::transaction(function () use ($actor, $vaultId, $folderId, $userId, $groupId, $role, $delegated): int {
            $vault = AccessResolver::lock($actor, $vaultId, 'share', true);
            abort_unless(($userId === null) !== ($groupId === null) && in_array($role, ['viewer', 'editor', 'admin'], true), 422);
            abort_if($userId === $actor->id || ($role !== 'admin' && $delegated !== []) ||
                array_diff($delegated, ['import', 'export', 'share']) !== [] ||
                ($folderId !== null && in_array('export', $delegated, true)), 422);
            if ($folderId !== null) {
                abort_unless(DB::table('folders')->where('vault_id', $vaultId)->where('id', $folderId)->whereNull('archived_at')->exists(), 404);
            }
            if ($userId !== null) {
                abort_unless(DB::table('users')->where('id', $userId)->where('is_active', true)->exists(), 422);
            } else {
                abort_unless(DB::table('knowledge_groups')->where('id', $groupId)->whereNull('archived_at')->exists(), 422);
                abort_if($vault->owner_id !== $actor->id && self::groupMember($groupId, $actor->id), 403);
            }
            $parentId = null;
            if ($vault->owner_id !== $actor->id) {
                // Uma única camada delegada: o descendente não pode voltar a
                // delegar. Exigir a origem explícita e todas as flags num grant.
                abort_if(in_array('share', $delegated, true), 403);
                $parents = DB::table('acl_grants')->where('vault_id', $vaultId)->whereNull('revoked_at')
                    ->whereNull('delegated_from_id')->where('role', 'admin')->where('allow_share', true)->orderBy('id')->get();
                foreach ($parents as $parent) {
                    if (self::principalMatches($parent, $actor->id) && self::covers($vaultId, $parent->folder_id, $folderId)
                        && (! in_array('import', $delegated, true) || $parent->allow_import)
                        && (! in_array('export', $delegated, true) || $parent->allow_export)) {
                        $parentId = $parent->id;
                        break;
                    }
                }
                abort_if($parentId === null, 403);
            }
            $id = DB::table('acl_grants')->insertGetId(['vault_id' => $vaultId, 'folder_id' => $folderId,
                'user_id' => $userId, 'group_id' => $groupId, 'issuer_id' => $actor->id, 'delegated_from_id' => $parentId, 'role' => $role,
                'allow_import' => in_array('import', $delegated, true), 'allow_export' => in_array('export', $delegated, true),
                'allow_share' => in_array('share', $delegated, true), 'created_at' => now(), 'updated_at' => now()]);
            self::bumpForSqlite($vaultId);

            return $id;
        });
    }

    public function revoke(User $actor, int $vaultId, int $grantId): void
    {
        DB::transaction(function () use ($actor, $vaultId, $grantId): void {
            $vault = AccessResolver::lock($actor, $vaultId, 'share', true);
            $grant = DB::table('acl_grants')->where('vault_id', $vaultId)->where('id', $grantId)->whereNull('revoked_at')
                ->when($vault->owner_id !== $actor->id, fn ($q) => $q->where('issuer_id', $actor->id)->whereNotNull('delegated_from_id'))->first();
            abort_if($grant === null, 404);
            abort_unless($vault->owner_id === $actor->id || ($grant->issuer_id === $actor->id && $grant->delegated_from_id !== null && self::validDelegation($grant)), 403);
            DB::table('acl_grants')->where('vault_id', $vaultId)->whereNull('revoked_at')
                ->where(fn ($q) => $q->where('id', $grantId)->orWhere('delegated_from_id', $grantId))
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
            self::bumpForSqlite($vaultId);
        });
    }

    /** Nenhuma concessão derivada sobrevive à origem ou ao vínculo de seu emissor. */
    public static function validDelegation(stdClass $grant): bool
    {
        if ($grant->delegated_from_id === null) {
            return true;
        }
        $parent = DB::table('acl_grants')->where('id', $grant->delegated_from_id)->where('vault_id', $grant->vault_id)
            ->whereNull('revoked_at')->whereNull('delegated_from_id')->where('role', 'admin')->where('allow_share', true)->first();

        return $parent !== null && ! $grant->allow_share
            && DB::table('users')->where('id', $grant->issuer_id)->where('is_active', true)->exists()
            && self::principalMatches($parent, (int) $grant->issuer_id)
            && self::covers((int) $grant->vault_id, $parent->folder_id, $grant->folder_id)
            && (! $grant->allow_import || $parent->allow_import) && (! $grant->allow_export || $parent->allow_export);
    }

    private static function principalMatches(stdClass $grant, int $userId): bool
    {
        return $grant->user_id !== null ? (int) $grant->user_id === $userId
            : ($grant->group_id !== null && self::groupMember((int) $grant->group_id, $userId));
    }

    private static function groupMember(int $groupId, int $userId): bool
    {
        return DB::table('group_memberships as m')->join('knowledge_groups as g', 'g.id', '=', 'm.group_id')
            ->where('m.group_id', $groupId)->where('m.user_id', $userId)->where('m.membership_active', true)
            ->whereNull('g.archived_at')->exists();
    }

    private static function covers(int $vaultId, ?int $source, ?int $target): bool
    {
        if ($source === null) {
            return true;
        }
        $seen = [];
        while ($target !== null && count($seen) <= 64) {
            if (isset($seen[$target])) {
                return false;
            }
            $seen[$target] = true;
            $folder = DB::table('folders')->where('vault_id', $vaultId)->where('id', $target)->whereNull('archived_at')->first();
            if ($folder === null) {
                return false;
            }
            if ($target === $source) {
                return true;
            }
            $target = $folder->parent_id === null ? null : (int) $folder->parent_id;
        }

        return false;
    }

    private static function bumpForSqlite(int $vaultId): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            DB::table('vaults')->where('id', $vaultId)->increment('authorization_epoch');
        }
    }
}
