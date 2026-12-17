<?php

namespace App\Support\Experimental\Access;

/**
 * Modelo candidato D02. Não é Policy; não lê banco, sessão, cache ou journal.
 * Null indica entrada inválida; lista vazia indica nenhuma capacidade.
 */
final class AclCandidate
{
    private const READ = ['read', 'download'];

    private const EDIT = ['read', 'download', 'write', 'create', 'archive', 'restore'];

    private const DELEGABLE = ['import', 'export', 'share'];

    /**
     * A cadeia vai da raiz à pasta alvo, com id, vault_id e parent_id.
     * activeGroups contém somente vínculos efetivos ativos fornecidos.
     * Cada grant informa vault_id, folder_id, principal_type, principal_id,
     * role e delegated (lista explícita). Não há grant de owner ou instância.
     */
    public static function resolve(int $vaultId, int $ownerId, int $actorId, bool $active, ?int $folderId, array $chain, array $activeGroups, array $grants): ?array
    {
        if ($vaultId < 1 || $ownerId < 1 || $actorId < 1
            || array_is_list($chain) === false || array_is_list($activeGroups) === false || array_is_list($grants) === false) {
            return null;
        }

        $ancestors = [];
        $parent = null;
        foreach ($chain as $folder) {
            if (is_array($folder) === false || ($folder['vault_id'] ?? null) !== $vaultId
                || is_int($folder['id'] ?? null) === false || $folder['id'] < 1
                || isset($ancestors[$folder['id']]) || array_key_exists('parent_id', $folder) === false
                || $folder['parent_id'] !== $parent) {
                return null;
            }
            $parent = $folder['id'];
            $ancestors[$parent] = true;
        }
        if ($parent !== $folderId) {
            return null;
        }

        $groups = [];
        foreach ($activeGroups as $group) {
            if (is_int($group) === false || $group < 1 || isset($groups[$group])) {
                return null;
            }
            $groups[$group] = true;
        }

        $capabilities = [];
        foreach ($grants as $grant) {
            if (is_array($grant) === false || ($grant['vault_id'] ?? null) !== $vaultId
                || array_key_exists('folder_id', $grant) === false
                || ($grant['folder_id'] !== null && (is_int($grant['folder_id']) === false || $grant['folder_id'] < 1))
                || in_array($grant['principal_type'] ?? null, ['user', 'group'], true) === false
                || is_int($grant['principal_id'] ?? null) === false || $grant['principal_id'] < 1
                || in_array($grant['role'] ?? null, ['admin', 'editor', 'viewer'], true) === false
                || is_array($grant['delegated'] ?? null) === false || array_is_list($grant['delegated']) === false) {
                return null;
            }

            foreach ($grant['delegated'] as $ability) {
                if ($grant['role'] !== 'admin' || in_array($ability, self::DELEGABLE, true) === false
                    || ($ability === 'export' && $grant['folder_id'] !== null)) {
                    return null;
                }
            }

            $principalMatches = $grant['principal_type'] === 'user'
                ? $grant['principal_id'] === $actorId : isset($groups[$grant['principal_id']]);
            if ($principalMatches === false || ($grant['folder_id'] !== null && isset($ancestors[$grant['folder_id']]) === false)) {
                continue;
            }

            $abilities = $grant['role'] === 'viewer' ? self::READ : self::EDIT;
            foreach (array_merge($abilities, $grant['delegated']) as $ability) {
                if ($ability !== 'export' || $folderId === null) {
                    $capabilities[$ability] = true;
                }
            }
        }

        if ($active === false) {
            return [];
        }

        if ($actorId === $ownerId) {
            foreach (array_merge(self::EDIT, ['import', 'share']) as $ability) {
                $capabilities[$ability] = true;
            }
            if ($folderId === null) {
                foreach (['export', 'transfer', 'delete-vault'] as $ability) {
                    $capabilities[$ability] = true;
                }
            }
        }

        $result = array_keys($capabilities);
        sort($result, SORT_STRING);

        return $result;
    }

    /**
     * Compara audiência efetiva fornecida. Não permite mudança de escopo;
     * não confirma procedência, completude, ACL atual ou autorização de move.
     */
    public static function sameAudience(int $sourceVaultId, int $targetVaultId, array $before, array $after): bool
    {
        if ($sourceVaultId < 1 || $sourceVaultId !== $targetVaultId || $before === [] || $after === []) {
            return false;
        }

        $left = self::canonicalAudience($before);
        $right = self::canonicalAudience($after);

        return $left !== null && $right !== null && $left === $right;
    }

    private static function canonicalAudience(array $audience): ?array
    {
        $allowed = array_merge(self::EDIT, self::DELEGABLE, ['transfer', 'delete-vault']);
        foreach ($audience as $id => $capabilities) {
            if (is_int($id) === false || $id < 1 || is_array($capabilities) === false
                || array_is_list($capabilities) === false || $capabilities === []) {
                return null;
            }
            foreach ($capabilities as $ability) {
                if (in_array($ability, $allowed, true) === false) {
                    return null;
                }
            }
            if (count(array_unique($capabilities)) !== count($capabilities)) {
                return null;
            }
            sort($capabilities, SORT_STRING);
            $audience[$id] = $capabilities;
        }
        ksort($audience, SORT_NUMERIC);

        return $audience;
    }
}
