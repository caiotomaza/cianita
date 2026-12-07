<?php

namespace App\Support\Experimental\Portability;

/** Regras candidatas sobre snapshots fornecidos; não é Policy, job, fila ou autorização real. */
final class PortableExportCandidate
{
    public static function allows(string $role, bool $active, bool $delegated, bool $scopeVerified): bool
    {
        return $active && $scopeVerified && ($role === 'owner' || ($role === 'admin' && $delegated));
    }

    /** Filtra pelo cofre e prefixo de segmentos exato, sem nomes de ancestrais no ZIP. */
    public static function project(int $vault, ?string $scope, array $rows, int $maxEntries, int $maxBytes): ?array
    {
        if ($vault < 1 || ($scope !== null && PortableVaultCandidate::pathKey($scope) === null)
            || ! array_is_list($rows) || $maxEntries < 1 || $maxEntries > 256 || count($rows) > 256) {
            return null;
        }
        $entries = [];
        $versions = [];
        foreach ($rows as $row) {
            if (! is_array($row) || ! is_int($row['vault_id'] ?? null) || ! is_string($row['path'] ?? null)) {
                return null;
            }
            if ($row['vault_id'] !== $vault || ($scope !== null && ! str_starts_with($row['path'], $scope.'/'))) {
                continue;
            }
            if (PortableVaultCandidate::pathKey($row['path']) === null || ($row['authorized'] ?? null) !== true || ($row['committed'] ?? null) !== true
                || ! is_int($row['version'] ?? null) || $row['version'] < 1 || ! is_string($row['bytes'] ?? null)
                || ! is_string($row['sha256'] ?? null) || hash('sha256', $row['bytes']) !== $row['sha256']) {
                return null;
            }
            $relative = $scope === null ? $row['path'] : substr($row['path'], strlen($scope) + 1);
            $entries[] = ['path' => $relative, 'kind' => $row['kind'] ?? null, 'bytes' => $row['bytes']];
            $versions[] = ['path' => $relative, 'kind' => $row['kind'] ?? null, 'version' => $row['version'], 'sha256' => $row['sha256']];
        }
        $manifest = PortableVaultCandidate::manifest($entries, $maxEntries, $maxBytes);
        if ($manifest === null) {
            return null;
        }
        usort($entries, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));
        usort($versions, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return ['entries' => $entries, 'snapshot' => hash('sha256', json_encode([$vault, $scope, $versions], JSON_THROW_ON_ERROR))];
    }

    /** Ticket interno candidato; expiração exclusiva e geração de autorização atual obrigatória. */
    public static function pending(int $actor, int $vault, ?string $scope, int $generation, string $snapshot, int $now, int $expires, bool $allowed): ?array
    {
        if (! $allowed || $actor < 1 || $vault < 1 || $generation < 1 || $now < 0 || $expires <= $now
            || ! self::hashValid($snapshot) || ($scope !== null && PortableVaultCandidate::pathKey($scope) === null)) {
            return null;
        }

        return ['actor' => $actor, 'vault' => $vault, 'scope' => $scope, 'generation' => $generation,
            'snapshot' => $snapshot, 'created' => $now, 'expires' => $expires, 'state' => 'pending', 'archive' => null];
    }

    public static function publish(array $ticket, int $actor, int $vault, ?string $scope, int $generation, int $now, bool $allowed, string $snapshot, string $archive, bool $verified): ?array
    {
        if (! self::current($ticket, $actor, $vault, $scope, $generation, $now, $allowed)
            || ($ticket['state'] ?? null) !== 'pending' || ($ticket['archive'] ?? null) !== null
            || ($ticket['snapshot'] ?? null) !== $snapshot || ! $verified || ! self::hashValid($archive)) {
            return null;
        }
        $ticket['state'] = 'ready';
        $ticket['archive'] = $archive;

        return $ticket;
    }

    public static function readable(array $ticket, int $actor, int $vault, ?string $scope, int $generation, int $now, bool $allowed, string $archive): bool
    {
        return self::current($ticket, $actor, $vault, $scope, $generation, $now, $allowed)
            && ($ticket['state'] ?? null) === 'ready' && self::hashValid($archive) && ($ticket['archive'] ?? null) === $archive;
    }

    private static function current(array $ticket, int $actor, int $vault, ?string $scope, int $generation, int $now, bool $allowed): bool
    {
        return $allowed && $actor > 0 && $vault > 0 && $generation > 0 && ($ticket['actor'] ?? null) === $actor
            && ($ticket['vault'] ?? null) === $vault && array_key_exists('scope', $ticket) && $ticket['scope'] === $scope
            && ($ticket['generation'] ?? null) === $generation && is_int($ticket['created'] ?? null)
            && is_int($ticket['expires'] ?? null) && $now >= $ticket['created'] && $now < $ticket['expires']
            && is_string($ticket['snapshot'] ?? null) && self::hashValid($ticket['snapshot']);
    }

    private static function hashValid(string $value): bool
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $value) === 1;
    }
}
