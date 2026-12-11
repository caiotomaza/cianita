<?php

namespace App\Services\Notes;

use InvalidArgumentException;

/**
 * Classificador experimental puro. Não autoriza nem executa transições.
 */
final class JournalInspection
{
    private const MAX_VERSION = 2147483647;

    public static function revisionPath(int $vaultId, string $noteId, string $revisionId): string
    {
        if ($vaultId < 1 || ! self::uuid($noteId) || ! self::uuid($revisionId)) {
            throw new InvalidArgumentException('Identificador de armazenamento invalido.');
        }

        return 'vaults/'.$vaultId.'/notes/'.$noteId.'/revisions/'.$revisionId.'.md';
    }

    public static function inspect(array $note, array $revision, ?string $observedHash, ?array $current = null, ?string $currentHash = null): string
    {
        if (! self::uuid($note['id'] ?? null) || ! is_int($note['vault_id'] ?? null)
            || $note['vault_id'] < 1 || ! self::uuid($revision['id'] ?? null)
            || ($revision['note_id'] ?? null) !== $note['id']
            || ($revision['vault_id'] ?? null) !== $note['vault_id']) {
            return 'invalid_scope';
        }

        $version = $note['version'] ?? null;
        $base = $revision['base_version'] ?? null;
        $target = $revision['version'] ?? null;
        $operation = $revision['operation'] ?? null;
        $baseline = $operation === 'baseline';
        $transition = $baseline
            ? is_int($base) && $base >= 1 && $target === $base && ($revision['status'] ?? null) === 'committed'
            : is_int($base) && $base >= 0 && $base < self::MAX_VERSION && $target === $base + 1
                && (($operation === 'create' && $base === 0) || ($operation === 'update' && $base >= 1));
        if (! is_int($version) || $version < 0 || $version > self::MAX_VERSION
            || ! $transition || ! is_bool($note['archived'] ?? null)
            || ! array_key_exists('revision_id', $note)
            || ! self::hash($revision['sha256'] ?? null)) {
            return 'invalid_state';
        }

        $pointer = $note['revision_id'];
        if ($pointer !== null && ! self::uuid($pointer)) {
            return 'invalid_state';
        }

        $status = $revision['status'] ?? null;
        if ($status === 'committed') {
            if ($target > $version || $pointer === null) {
                return 'invalid_state';
            }

            if (! self::hash($observedHash) || ! hash_equals($revision['sha256'], $observedHash)) {
                return 'content_unverified';
            }

            return $pointer === $revision['id'] ? 'current_verified' : 'historical_verified';
        }

        if ($status !== 'prepared' || $note['archived'] || $version !== $base
            || $pointer === $revision['id']) {
            return 'invalid_state';
        }

        if ($operation === 'create' && $pointer !== null) {
            return 'invalid_state';
        }

        if ($operation === 'update') {
            if ($pointer === null || $current === null || ($current['id'] ?? null) !== $pointer
                || ($current['note_id'] ?? null) !== $note['id']
                || ($current['vault_id'] ?? null) !== $note['vault_id']
                || ($current['status'] ?? null) !== 'committed'
                || ! is_int($current['version'] ?? null) || $current['version'] < 1
                || $current['version'] > $base || ! self::hash($current['sha256'] ?? null)
                || ! self::hash($currentHash) || ! hash_equals($current['sha256'], $currentHash)) {
                return 'invalid_current_reference';
            }
        }

        if ($observedHash === null) {
            return 'missing_or_unreadable';
        }

        if (! self::hash($observedHash) || ! hash_equals($revision['sha256'], $observedHash)) {
            return 'content_unverified';
        }

        // Candidato a inspeção sob lock, nunca permissão para publicar.
        return 'prepared_candidate_only';
    }

    private static function uuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $value) === 1;
    }

    private static function hash(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{64}\z/', $value) === 1;
    }
}
