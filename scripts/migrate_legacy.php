<?php

// Bridge interno do operador Docker; não é rota nem comando de usuário.
require __DIR__.'/../vendor/autoload.php';

use App\Services\Notes\LegacyMigrationService;
use Illuminate\Contracts\Console\Kernel;

try {
    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    $marker = '/app/storage/.cianita-migration-incomplete';
    if (PHP_SAPI !== 'cli' || @file_get_contents('/tmp/cianita-backup-ready') !== 'migrate'
        || is_link($marker) || ! is_file($marker)
        || preg_match('/\\A[0-9a-f]{64}\\z/', $data['plan_id']) !== 1
        || ! hash_equals($data['plan_id'], (string) file_get_contents($marker))) {
        throw new RuntimeException('Guard exclusivo ausente.');
    }
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    (new LegacyMigrationService)->apply($data['candidates']);
    echo "OK\n";
} catch (Throwable) {
    fwrite(STDERR, "Migracao nao confirmada; preservar originais e checkpoint.\n");
    exit(1);
}
