<?php

namespace App\Support\Experimental;

/** Limites fornecidos pelo operador; sem coleta, retenção ou auditoria operacional. */
final class OperationalSignalsCandidate
{
    public static function classify(?int $freeBytes, int $minFree, ?int $failedJobs, ?int $queuedJobs, int $maxQueued, ?int $pendingReconciliation, ?int $verifiedBackupAt, int $now, int $maxBackupAge): ?array
    {
        if ($minFree < 1 || $maxQueued < 0 || $now < 0 || $maxBackupAge < 1) {
            return null;
        }
        foreach ([$freeBytes, $failedJobs, $queuedJobs, $pendingReconciliation, $verifiedBackupAt] as $value) {
            if ($value !== null && $value < 0) {
                return null;
            }
        }
        if ($verifiedBackupAt !== null && $verifiedBackupAt > $now) {
            return null;
        }

        return [
            'space' => self::signal($freeBytes, static fn (int $v): bool => $v < $minFree),
            'failed_jobs' => self::signal($failedJobs, static fn (int $v): bool => $v > 0),
            'queue' => self::signal($queuedJobs, static fn (int $v): bool => $v > $maxQueued),
            'reconciliation' => self::signal($pendingReconciliation, static fn (int $v): bool => $v > 0),
            'backup' => self::signal($verifiedBackupAt, static fn (int $v): bool => $now - $v > $maxBackupAge),
        ];
    }

    private static function signal(?int $value, callable $alert): string
    {
        return $value === null ? 'unknown' : ($alert($value) ? 'alert' : 'ok');
    }

    /** Allowlist, sem copiar contexto arbitrário; IDs devem vir do servidor. */
    public static function auditEvent(array $input): ?array
    {
        $event = $input['event'] ?? null;
        $actor = $input['actor'] ?? null;
        $target = $input['target'] ?? null;
        $at = $input['at'] ?? null;
        $result = $input['result'] ?? null;
        if (! in_array($event, ['login', 'logout', 'grant', 'revoke', 'admin', 'destructive'], true)
            || ! in_array($result, ['allowed', 'denied', 'failed'], true)
            || ! is_int($at) || $at < 0
            || ($actor === null && ! ($event === 'login' && $result !== 'allowed'))
            || ($actor !== null && (! is_int($actor) || $actor < 1))
            || ($target !== null && (! is_int($target) || $target < 1))
            || (in_array($event, ['grant', 'revoke', 'admin', 'destructive'], true) && $target === null)) {
            return null;
        }

        return ['event' => $event, 'actor' => $actor, 'target' => $target, 'at' => $at, 'result' => $result];
    }

    public static function canReadAudit(string $role, bool $active, bool $explicitCapability, bool $reauthenticated, int $generation, int $currentGeneration): bool
    {
        return $role === 'instance-operator' && $active && $explicitCapability && $reauthenticated
            && $generation > 0 && $generation === $currentGeneration;
    }
}
