<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Emissão explícita pelo titular. Delegação de emissão é integrada na tarefa 09. */
final class GrantService
{
    public function issue(User $actor, int $vaultId, ?int $folderId, ?int $userId, ?int $groupId, string $role, array $delegated = []): int
    {
        return DB::transaction(function () use ($actor, $vaultId, $folderId, $userId, $groupId, $role, $delegated): int {
            AccessResolver::lock($actor, $vaultId, 'transfer');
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
            }
            $id = DB::table('acl_grants')->insertGetId(['vault_id' => $vaultId, 'folder_id' => $folderId,
                'user_id' => $userId, 'group_id' => $groupId, 'issuer_id' => $actor->id, 'role' => $role,
                'allow_import' => in_array('import', $delegated, true), 'allow_export' => in_array('export', $delegated, true),
                'allow_share' => in_array('share', $delegated, true), 'created_at' => now(), 'updated_at' => now()]);
            self::bumpForSqlite($vaultId);

            return $id;
        });
    }

    public function revoke(User $actor, int $vaultId, int $grantId): void
    {
        DB::transaction(function () use ($actor, $vaultId, $grantId): void {
            AccessResolver::lock($actor, $vaultId, 'transfer');
            abort_unless(DB::table('acl_grants')->where('vault_id', $vaultId)->where('id', $grantId)
                ->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]) === 1, 404);
            self::bumpForSqlite($vaultId);
        });
    }

    private static function bumpForSqlite(int $vaultId): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            DB::table('vaults')->where('id', $vaultId)->increment('authorization_epoch');
        }
    }
}
