<?php

// Interface operacional restrita ao console do operador, sem rotas HTTP.
// Entrada privada por stdin; saída jamais deve ir para logs.
require __DIR__.'/../vendor/autoload.php';

use App\Services\Backup\BackupRecoveryCandidate;

try {
    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $args = [$data['commit'], $data['postgres'], $data['entries'], $data['core'], $data['logical_sha256']];
    if (isset($data['manifest'])) {
        BackupRecoveryCandidate::verify($data['manifest'], ...$args);
        echo "OK\n";
    } else {
        echo json_encode(BackupRecoveryCandidate::create(...$args), JSON_THROW_ON_ERROR);
    }
} catch (Throwable) {
    fwrite(STDERR, "Contrato de backup rejeitado.\n");
    exit(1);
}
