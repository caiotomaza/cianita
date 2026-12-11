<?php

// Interface operacional restrita ao console do operador, sem rotas HTTP.
// Entrada privada por stdin; saída jamais deve ir para logs.
require __DIR__.'/../vendor/autoload.php';

use App\Services\Backup\BackupRecoveryCandidate;
use App\Services\Notes\LegacyMigrationPlanner;

try {
    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $args = [$data['commit'], $data['postgres'], $data['entries'], $data['core'], $data['logical_sha256']];
    if (isset($data['manifest'])) {
        BackupRecoveryCandidate::verify($data['manifest'], ...$args);
        if (($data['legacy_plan'] ?? false) === true) {
            echo json_encode(LegacyMigrationPlanner::summarizeVerified($data['core'], $data['entries']), JSON_THROW_ON_ERROR);
        } else {
            echo "OK\n";
        }
    } else {
        echo json_encode(BackupRecoveryCandidate::create(...$args), JSON_THROW_ON_ERROR);
    }
} catch (Throwable) {
    fwrite(STDERR, "Contrato de backup rejeitado.\n");
    exit(1);
}
