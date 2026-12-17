<?php

namespace App\Services\Backup;

use InvalidArgumentException;

/**
 * Contrato experimental de inventário. Não acessa disco, banco ou segredos.
 * Não autoriza restore nem comprova autenticidade ou consistência do snapshot.
 */
final class BackupManifest
{
    private const FORMAT_VERSION = 1;

    private const POSTGRES_MAJOR = 17;

    public static function create(string $sourceCommit, int $postgresMajor, array $entries): array
    {
        if (preg_match('/\A[0-9a-f]{40}\z/', $sourceCommit) !== 1 || $postgresMajor !== self::POSTGRES_MAJOR) {
            throw new InvalidArgumentException('Origem ou versao PostgreSQL incompativel.');
        }

        return [
            'format_version' => self::FORMAT_VERSION,
            'state' => 'complete',
            'source_commit' => $sourceCommit,
            'postgres_major' => $postgresMajor,
            'entries' => array_values(self::index($entries)),
        ];
    }

    /**
     * Compara dois inventários em memória. O chamador futuro deverá obter
     * os metadados observados de uma árvore imutável e autenticada.
     */
    public static function verify(array $manifest, array $observed, string $expectedCommit, int $expectedPostgresMajor): void
    {
        self::requireKeys($manifest, ['format_version', 'state', 'source_commit', 'postgres_major', 'entries']);

        if ($manifest['format_version'] !== self::FORMAT_VERSION || $manifest['state'] !== 'complete'
            || $manifest['source_commit'] !== $expectedCommit || $manifest['postgres_major'] !== $expectedPostgresMajor
            || ! is_array($manifest['entries'])) {
            throw new InvalidArgumentException('Manifesto incompleto ou incompativel.');
        }

        $expected = self::create($expectedCommit, $expectedPostgresMajor, $observed);
        if (self::index($manifest['entries']) !== self::index($expected['entries'])) {
            throw new InvalidArgumentException('Inventario divergente.');
        }
    }

    private static function index(array $entries): array
    {
        if (! array_is_list($entries)) {
            throw new InvalidArgumentException('Inventario deve ser uma lista.');
        }

        $indexed = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                throw new InvalidArgumentException('Entrada de inventario invalida.');
            }

            self::requireKeys($entry, ['path', 'size', 'sha256']);
            if (! is_string($entry['path']) || ! self::validPath($entry['path'])
                || ! is_int($entry['size']) || $entry['size'] < 0
                || ! is_string($entry['sha256']) || preg_match('/\A[0-9a-f]{64}\z/', $entry['sha256']) !== 1) {
                throw new InvalidArgumentException('Entrada de inventario invalida.');
            }

            $path = $entry['path'];
            if (isset($indexed[$path])) {
                throw new InvalidArgumentException('Entrada duplicada.');
            }

            $indexed[$path] = [
                'path' => $path,
                'size' => $entry['size'],
                'sha256' => $entry['sha256'],
            ];
        }

        if (! isset($indexed['database.dump']) || $indexed['database.dump']['size'] === 0) {
            throw new InvalidArgumentException('Dump ausente ou vazio.');
        }

        foreach (array_keys($indexed) as $path) {
            $parts = explode('/', $path);
            array_pop($parts);
            while ($parts !== []) {
                if (isset($indexed[implode('/', $parts)])) {
                    throw new InvalidArgumentException('Colisao entre arquivo e diretorio.');
                }

                array_pop($parts);
            }
        }

        ksort($indexed, SORT_STRING);

        return $indexed;
    }

    private static function validPath(string $path): bool
    {
        if ($path === 'database.dump') {
            return true;
        }

        if (! str_starts_with($path, 'private/') || preg_match('//u', $path) !== 1
            || str_contains($path, '\\') || str_contains($path, ':')
            || preg_match('/[\x00-\x1f\x7f]/', $path) !== 0) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..'
                || str_ends_with($segment, '.') || str_ends_with($segment, ' ')) {
                return false;
            }
        }

        return true;
    }

    private static function requireKeys(array $value, array $keys): void
    {
        if (count($value) !== count($keys) || array_diff($keys, array_keys($value)) !== []) {
            throw new InvalidArgumentException('Campos do manifesto invalidos.');
        }
    }
}
