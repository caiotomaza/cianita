<?php

namespace App\Services\Backup;

use InvalidArgumentException;

final class AclRecoveryContract
{
    public static function validate(array $core, array $users, array $vaults): void
    {
        $grants = $core['acl_grants'] ?? null;
        self::require(is_array($grants) && array_is_list($grants));
        $folders = array_column($core['folders'], null, 'id');
        $groups = array_column($core['groups'], null, 'id');
        $index = [];
        foreach ($grants as $grant) {
            self::require(is_array($grant) && is_int($grant['id'] ?? null) && $grant['id'] > 0 && ! isset($index[$grant['id']])
                && is_int($grant['vault_id'] ?? null) && isset($vaults[$grant['vault_id']])
                && is_int($grant['issuer_id'] ?? null) && isset($users[$grant['issuer_id']])
                && in_array($grant['role'] ?? null, ['viewer', 'editor', 'admin'], true)
                && is_bool($grant['revoked'] ?? null));
            foreach (['folder_id', 'user_id', 'group_id', 'delegated_from_id'] as $key) {
                self::require(array_key_exists($key, $grant) && ($grant[$key] === null || is_int($grant[$key])));
            }
            self::require(($grant['user_id'] === null) !== ($grant['group_id'] === null));
            self::require($grant['user_id'] === null || (isset($users[$grant['user_id']]) && $grant['user_id'] !== $grant['issuer_id']));
            self::require($grant['group_id'] === null || isset($groups[$grant['group_id']]));
            self::require($grant['folder_id'] === null || (isset($folders[$grant['folder_id']]) && $folders[$grant['folder_id']]['vault_id'] === $grant['vault_id']));
            foreach (['allow_import', 'allow_export', 'allow_share'] as $flag) {
                self::require(is_bool($grant[$flag] ?? null) && (! $grant[$flag] || $grant['role'] === 'admin'));
            }
            self::require($grant['folder_id'] === null || ! $grant['allow_export']);
            $index[$grant['id']] = $grant;
        }
        foreach ($index as $grant) {
            if ($grant['delegated_from_id'] === null) {
                continue;
            }
            $parent = $index[$grant['delegated_from_id']] ?? null;
            self::require($parent !== null && $parent['vault_id'] === $grant['vault_id']
                && $parent['delegated_from_id'] === null && $parent['role'] === 'admin' && $parent['allow_share'] && ! $grant['allow_share']
                && (! $grant['allow_import'] || $parent['allow_import']) && (! $grant['allow_export'] || $parent['allow_export']));
            self::require($parent['user_id'] === null || $parent['user_id'] === $grant['issuer_id']);
            if ($parent['folder_id'] !== null && ! $parent['revoked'] && ! $grant['revoked']) {
                $cursor = $grant['folder_id'];
                $seen = [];
                while ($cursor !== null && $cursor !== $parent['folder_id'] && ! isset($seen[$cursor])) {
                    $seen[$cursor] = true;
                    $cursor = $folders[$cursor]['parent_id'];
                }
                self::require($cursor === $parent['folder_id']);
            }
        }
    }

    private static function require(bool $valid): void
    {
        if (! $valid) {
            throw new InvalidArgumentException('Contrato de ACL inválido.');
        }
    }
}
