<?php

namespace App\Services\Notes;

/**
 * Classificação pura, reutilizada pelo dry-run offline após verificação do contrato.
 * Nenhuma autorização, leitura de arquivo, lock ou mutação é executada aqui.
 */
final class LegacyMigrationPlanner
{
    private const MAX_VERSION = 2147483647;

    public static function inspect(int $expectedVaultId, array $note, array $revisions, ?string $snapshotHash, ?string $observedHash): array
    {
        if ($expectedVaultId < 1 || ($note['vault_id'] ?? null) !== $expectedVaultId) {
            return ['status' => 'scope_mismatch'];
        }

        if (! self::validUuid($note['id'] ?? null)) {
            return ['status' => 'invalid_metadata'];
        }

        $report = ['note_id' => $note['id']];
        $version = $note['version'] ?? null;
        if (! is_int($version) || $version < 1 || $version > self::MAX_VERSION
            || ! is_bool($note['archived'] ?? null) || ! array_key_exists('revision_id', $note)
            || ! array_is_list($revisions)) {
            return $report + ['status' => 'invalid_metadata'];
        }

        $pointer = $note['revision_id'];
        if ($pointer !== null && ! self::validUuid($pointer)) {
            return $report + ['status' => 'invalid_reference'];
        }

        $indexed = [];
        foreach ($revisions as $revision) {
            if (! is_array($revision) || ! self::validUuid($revision['id'] ?? null)
                || ($revision['note_id'] ?? null) !== $note['id']
                || ($revision['vault_id'] ?? null) !== $expectedVaultId
                || isset($indexed[$revision['id']])) {
                return $report + ['status' => 'invalid_reference'];
            }

            $status = $revision['status'] ?? null;
            if ($status === 'prepared') {
                return $report + ['status' => 'journal_pending'];
            }

            $contentVersion = $revision['version'] ?? null;
            if ($status !== 'committed' || ! is_int($contentVersion)
                || $contentVersion < 1 || $contentVersion > $version
                || ! self::validHash($revision['sha256'] ?? null)) {
                return $report + ['status' => 'invalid_reference'];
            }

            $indexed[$revision['id']] = $revision;
        }

        if ($pointer !== null) {
            $current = $indexed[$pointer] ?? null;
            if ($current === null) {
                return $report + ['status' => 'invalid_reference'];
            }

            if (! self::validHash($observedHash) || ! hash_equals($current['sha256'], $observedHash)) {
                return $report + ['status' => 'content_unverified'];
            }

            // Só confirma a referência atual fornecida, não a origem nem o histórico.
            return $report + ['status' => 'already_versioned'];
        }

        if ($indexed !== []) {
            return $report + ['status' => 'ambiguous_history'];
        }

        if ($version === self::MAX_VERSION) {
            return $report + ['status' => 'version_exhausted'];
        }

        if (! self::validHash($snapshotHash) || ! self::validHash($observedHash)
            || ! hash_equals($snapshotHash, $observedHash)) {
            return $report + ['status' => 'content_unverified'];
        }

        // Hipótese a aprovar: registrar baseline do conteúdo observado, sem
        // incrementar versão lógica nem inventar uma edição histórica.
        return $report + [
            'status' => 'candidate_only',
            'logical_version' => $version,
            'candidate_content_version' => $version,
            'archived' => $note['archived'],
        ];
    }

    /** Usar somente após BackupRecoveryCandidate::verify com inventário observado. */
    public static function summarizeVerified(array $core, array $entries): array
    {
        $counts = [
            'active_candidates' => 0,
            'archived_candidates' => 0,
            'already_versioned' => 0,
            'version_zero_excluded' => 0,
            'blocked' => 0,
        ];
        $revisions = [];
        foreach ($core['revisions'] as $revision) {
            $revisions[$revision['note_id']][] = $revision;
        }
        $files = array_column($entries, 'sha256', 'path');
        foreach ($core['notes'] as $note) {
            if ($note['version'] === 0) {
                // O contrato já validou tombstone terminal; nunca migrar versão zero.
                $counts['version_zero_excluded']++;

                continue;
            }
            if ($note['revision_id'] !== null) {
                // O contrato verifica ponteiro, escopo e histórico confirmado.
                $counts['already_versioned']++;

                continue;
            }
            $path = 'private/vaults/'.$note['vault_id'].'/notes/'.$note['id'].'.md';
            $hash = $files[$path] ?? null;
            $result = self::inspect($note['vault_id'], $note, $revisions[$note['id']] ?? [], $hash, $hash);
            if ($result['status'] !== 'candidate_only') {
                $counts['blocked']++;

                continue;
            }
            $counts[$note['archived'] ? 'archived_candidates' : 'active_candidates']++;
        }

        return $counts;
    }

    private static function validUuid(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $value) === 1;
    }

    private static function validHash(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9a-f]{64}\z/', $value) === 1;
    }
}
