<?php

namespace App\Support\Experimental\Knowledge;

use Normalizer;

/**
 * PoC de caminhos lógicos. Não lê/escreve DB, filesystem ou ACL.
 * Entradas são snapshots fornecidos pelo chamador; nenhuma autorização é concedida.
 */
final class LogicalTree
{
    public static function segment(string $name, int $maxBytes): ?string
    {
        if ($maxBytes < 1 || strlen($name) > $maxBytes || mb_check_encoding($name, 'UTF-8') === false) {
            return null;
        }

        $name = Normalizer::normalize($name, Normalizer::FORM_C);
        if ($name === false || $name === '' || strlen($name) > $maxBytes
            || preg_match('/[\p{C}\p{Zl}\p{Zp}<>:"\/\\\\|?*%]/u', $name) !== 0
            || preg_match('/^\s|\s$|\.$/u', $name) !== 0
            || preg_match('/^(?:con|prn|aux|nul|com[1-9¹²³]|lpt[1-9¹²³])(?:\.|$)/iu', $name) !== 0
            || in_array($name, ['.', '..'], true)) {
            return null;
        }

        return $name;
    }

    /**
     * Caminhos relativos por ID, ou falha integral.
     * Cada linha: id, vault_id, parent_id (null na raiz), name.
     * Incluir inclusive pastas arquivadas; não interpretar ausência como autorização.
     *
     * @return array<int, string>|null
     */
    public static function paths(int $vaultId, array $folders, int $maxNodes, int $maxDepth, int $maxSegmentBytes, int $maxPathBytes): ?array
    {
        if ($vaultId < 1 || $maxNodes < 1 || $maxDepth < 1 || $maxSegmentBytes < 1
            || $maxPathBytes < 1 || array_is_list($folders) === false || count($folders) > $maxNodes) {
            return null;
        }

        $nodes = [];
        $siblings = [];
        foreach ($folders as $folder) {
            if (is_array($folder) === false || ($folder['vault_id'] ?? null) !== $vaultId
                || is_int($folder['id'] ?? null) === false || $folder['id'] < 1 || isset($nodes[$folder['id']])
                || array_key_exists('parent_id', $folder) === false
                || ($folder['parent_id'] !== null && (is_int($folder['parent_id']) === false || $folder['parent_id'] < 1))
                || is_string($folder['name'] ?? null) === false) {
                return null;
            }

            $name = self::segment($folder['name'], $maxSegmentBytes);
            if ($name === null) {
                return null;
            }

            $key = Normalizer::normalize(mb_convert_case($name, MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_C);
            $parent = $folder['parent_id'];
            if ($key === false || isset($siblings[$parent ?? 0][$key])) {
                return null;
            }

            $siblings[$parent ?? 0][$key] = true;
            $nodes[$folder['id']] = ['parent' => $parent, 'name' => $name];
        }

        $paths = [];
        foreach ($nodes as $id => $node) {
            $seen = [];
            $segments = [];
            $bytes = 0;
            $cursor = $id;
            while ($cursor !== null) {
                if (isset($nodes[$cursor]) === false || isset($seen[$cursor]) || count($segments) >= $maxDepth) {
                    return null;
                }

                $seen[$cursor] = true;
                $segment = $nodes[$cursor]['name'];
                $bytes += strlen($segment) + ($segments === [] ? 0 : 1);
                if ($bytes > $maxPathBytes) {
                    return null;
                }

                $segments[] = $segment;
                $cursor = $nodes[$cursor]['parent'];
            }

            $paths[$id] = implode('/', array_reverse($segments));
        }

        ksort($paths, SORT_NUMERIC);

        return $paths;
    }

    /**
     * Valida o snapshot no mesmo cofre antes de verificar o vínculo da nota.
     * A existência do ID não substitui autorização ou revalidação no banco.
     */
    public static function noteParentCandidate(int $vaultId, int $noteVaultId, ?int $folderId, array $folders, int $maxNodes, int $maxDepth, int $maxSegmentBytes, int $maxPathBytes): bool
    {
        if ($vaultId < 1 || $vaultId !== $noteVaultId) {
            return false;
        }

        $paths = self::paths($vaultId, $folders, $maxNodes, $maxDepth, $maxSegmentBytes, $maxPathBytes);

        return $paths !== null && ($folderId === null || ($folderId > 0 && isset($paths[$folderId])));
    }

    /**
     * Compara mapas efetivos fornecidos (user_id => papel). Igualdade é condição
     * necessária, não suficiente; não prova completude, frescor ou autorização.
     * Escopos cruzados e públicos desconhecidos/vazios sempre falham.
     */
    public static function sameAudienceCandidate(int $sourceVaultId, int $targetVaultId, ?array $before, ?array $after): bool
    {
        if ($sourceVaultId < 1 || $sourceVaultId !== $targetVaultId
            || self::validAudience($before) === false || self::validAudience($after) === false) {
            return false;
        }

        ksort($before, SORT_NUMERIC);
        ksort($after, SORT_NUMERIC);

        return $before === $after;
    }

    private static function validAudience(?array $audience): bool
    {
        if ($audience === null || $audience === []) {
            return false;
        }

        $owners = 0;
        foreach ($audience as $id => $role) {
            if (is_int($id) === false || $id < 1 || in_array($role, ['owner', 'editor', 'viewer'], true) === false) {
                return false;
            }

            $owners += $role === 'owner' ? 1 : 0;
        }

        return $owners === 1;
    }
}
