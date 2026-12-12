<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Support\VaultMembership;
use Illuminate\Support\Facades\DB;

final class SharingInventory
{
    private const LIMIT = 200;

    /** Inventário de origens, não uma lista de destinatários nem cálculo de audiência. */
    public function overview(User $actor, int $vaultId, ?int $folderId): array
    {
        return DB::transaction(function () use ($actor, $vaultId, $folderId): array {
            $vault = AccessResolver::lock($actor, $vaultId, 'share', false, $folderId);
            $owner = $vault->owner_id === $actor->id;
            $snapshot = AccessResolver::snapshot($actor, $vaultId);
            abort_if($snapshot === null, 403);

            $ancestors = [];
            $cursor = $folderId;
            $folderName = null;
            while ($cursor !== null) {
                abort_if(isset($ancestors[$cursor]) || count($ancestors) >= 65, 409);
                $folder = DB::table('folders')->where('vault_id', $vaultId)->where('id', $cursor)
                    ->whereNull('archived_at')->first(['parent_id', 'name']);
                abort_if($folder === null, 404);
                $folderName ??= $folder->name;
                $ancestors[$cursor] = true;
                $cursor = $folder->parent_id === null ? null : (int) $folder->parent_id;
            }

            $grants = DB::table('acl_grants as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->leftJoin('knowledge_groups as g', 'g.id', '=', 'a.group_id')
                ->where('a.vault_id', $vaultId)->whereNull('a.revoked_at')
                ->where(fn ($q) => $q->whereNull('a.folder_id')->orWhereIn('a.folder_id', array_keys($ancestors)))
                ->when(! $owner, fn ($q) => $q->where('a.issuer_id', $actor->id)->whereNotNull('a.delegated_from_id'))
                ->orderBy('a.id')->limit(self::LIMIT + 1)
                ->get(['a.*', 'u.name as user_name', 'u.is_active as user_active', 'g.name as group_name', 'g.archived_at as group_archived']);
            abort_if($grants->count() > self::LIMIT, 409, 'Inventário excede o limite de consulta.');

            $entries = [];
            if ($owner) {
                $entries[] = [
                    'grant_id' => null, 'principal_type' => 'user', 'principal_id' => $actor->id,
                    'name' => $actor->name, 'role' => 'owner', 'source' => 'owner',
                    'origin' => self::origin(null, $folderId), 'delegated' => [], 'eligible' => true,
                ];
                $legacy = DB::table('vault_user as m')->join('users as u', 'u.id', '=', 'm.user_id')
                    ->where('m.vault_id', $vaultId)->where('m.user_id', '<>', $actor->id)
                    ->whereIn('m.role', VaultMembership::rolesFor('view'))
                    ->orderBy('m.user_id')->limit(self::LIMIT + 1)
                    ->get(['m.user_id', 'm.role', 'u.name', 'u.is_active']);
                abort_if($legacy->count() + $grants->count() + 1 > self::LIMIT, 409, 'Inventário excede o limite de consulta.');
                foreach ($legacy as $member) {
                    $entries[] = [
                        'grant_id' => null, 'principal_type' => 'user', 'principal_id' => (int) $member->user_id,
                        'name' => $member->name, 'role' => $member->role, 'source' => 'legacy',
                        'origin' => self::origin(null, $folderId), 'delegated' => [], 'eligible' => (bool) $member->is_active,
                    ];
                }
            }

            foreach ($grants as $grant) {
                $valid = GrantService::validDelegation($grant);
                // Delegado não consulta concessões de terceiros ou origens privadas.
                if (! $owner && (! $valid || ! AccessResolver::scopeAllows($snapshot, 'share', $grant->folder_id === null ? null : (int) $grant->folder_id))) {
                    continue;
                }
                $delegated = [];
                foreach (['import', 'export', 'share'] as $ability) {
                    if ($grant->{'allow_'.$ability}) {
                        $delegated[] = $ability;
                    }
                }
                $user = $grant->user_id !== null;
                $entries[] = [
                    'grant_id' => (int) $grant->id, 'principal_type' => $user ? 'user' : 'group',
                    'principal_id' => (int) ($grant->user_id ?? $grant->group_id),
                    'name' => $user ? $grant->user_name : $grant->group_name,
                    'role' => $grant->role, 'source' => 'explicit',
                    'origin' => self::origin($grant->folder_id === null ? null : (int) $grant->folder_id, $folderId),
                    'delegated' => $delegated,
                    'eligible' => $valid && ($user ? (bool) $grant->user_active : $grant->group_name !== null && $grant->group_archived === null),
                ];
            }

            return [
                'vault_id' => $vaultId, 'folder_id' => $folderId,
                'scope_name' => $folderName ?? $snapshot['name'],
                'coverage' => $owner ? 'owner' : 'issued', 'entries' => $entries,
            ];
        });
    }

    /** A origem já deve ter sido validada e filtrada pelo servidor. */
    public static function origin(?int $source, ?int $target): string
    {
        return $source === $target ? 'direct' : 'inherited';
    }
}
