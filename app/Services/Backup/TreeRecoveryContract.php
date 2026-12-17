<?php

namespace App\Services\Backup;

use App\Services\Notes\FolderNames;
use InvalidArgumentException;

final class TreeRecoveryContract
{
    public static function validate(mixed $folders, array $vaults, array $notes): void
    {
        self::require(is_array($folders) && array_is_list($folders));
        $trees = [];
        $index = [];
        foreach ($folders as $folder) {
            self::require(is_array($folder) && is_int($folder['id'] ?? null) && $folder['id'] > 0
                && ! isset($index[$folder['id']]) && is_int($folder['vault_id'] ?? null) && isset($vaults[$folder['vault_id']])
                && is_string($folder['name'] ?? null) && FolderNames::normalize($folder['name']) === $folder['name']
                && is_string($folder['name_key'] ?? null) && FolderNames::key($folder['name']) === $folder['name_key']
                && is_int($folder['version'] ?? null) && $folder['version'] > 0 && $folder['version'] <= 2147483647
                && is_bool($folder['archived'] ?? null));
            $index[$folder['id']] = $folder;
            $trees[$folder['vault_id']][] = $folder;
        }
        foreach ($vaults as $vault) {
            self::require(is_int($vault['tree_version'] ?? null) && $vault['tree_version'] >= 0 && $vault['tree_version'] <= 2147483647);
            self::require(FolderNames::paths($vault['id'], $trees[$vault['id']] ?? []) !== null);
        }
        foreach ($index as $folder) {
            self::require($folder['parent_id'] === null || $folder['archived'] || ! $index[$folder['parent_id']]['archived']);
        }
        foreach ($notes as $note) {
            self::require(array_key_exists('folder_id', $note));
            $id = $note['folder_id'];
            self::require($id === null || (is_int($id) && isset($index[$id])
                && $index[$id]['vault_id'] === $note['vault_id'] && ($note['archived'] || ! $index[$id]['archived'])));
        }
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new InvalidArgumentException('Contrato de árvore lógica inválido.');
        }
    }
}
