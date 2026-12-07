<?php

namespace App\Support\Experimental\Documents;

/** Somente contrato de nomes e limites. Nunca resolve paths no host ou remove arquivos. */
final class PreviewStagingCandidate
{
    public static function names(string $task, string $attempt): ?array
    {
        foreach ([$task, $attempt] as $id) {
            if (preg_match('/\A[0-9a-f]{64}\z/', $id) !== 1) {
                return null;
            }
        }

        return ['scope' => $task.'-'.$attempt, 'input' => 'original', 'output' => 'preview', 'scratch' => 'scratch'];
    }

    public static function withinLimits(int $input, int $output, int $scratch, int $maxInput, int $maxOutput, int $maxTotal): bool
    {
        return $input > 0 && $output >= 0 && $scratch >= 0 && $maxInput > 0 && $maxOutput > 0 && $maxTotal > 0
            && $input <= $maxInput && $output <= $maxOutput && $input <= $maxTotal
            && $output <= $maxTotal - $input && $scratch <= $maxTotal - $input - $output;
    }

    /** Inventário candidato de limpeza: rejeitar desconhecidos, links e processo vivo. */
    public static function cleanupAllowed(string $expectedScope, string $observedScope, bool $exclusive, bool $processStopped, array $entries): bool
    {
        if (preg_match('/\A[0-9a-f]{64}-[0-9a-f]{64}\z/', $expectedScope) !== 1 || $expectedScope !== $observedScope
            || ! $exclusive || ! $processStopped || ! array_is_list($entries) || count($entries) > 3) {
            return false;
        }
        $seen = [];
        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['name'] ?? null)
                || ! in_array($entry['name'], ['original', 'preview', 'scratch'], true)
                || ($entry['regular'] ?? null) !== true || ($entry['symlink'] ?? null) !== false
                || ($entry['hardlinks'] ?? null) !== 1 || isset($seen[$entry['name']])) {
                return false;
            }
            $seen[$entry['name']] = true;
        }

        return true;
    }
}
