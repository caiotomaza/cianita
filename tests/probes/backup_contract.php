<?php

// Bridge somente do ensaio CI; entrada/saída privada, sem Laravel ou credenciais.
require __DIR__.'/../../app/Services/Backup/BackupManifest.php';
require __DIR__.'/../../app/Services/Notes/JournalInspection.php';
require __DIR__.'/../../app/Services/Backup/GroupRecoveryContract.php';
require __DIR__.'/../../app/Support/Experimental/Knowledge/LogicalTree.php';
require __DIR__.'/../../app/Services/Notes/FolderNames.php';
require __DIR__.'/../../app/Services/Backup/TreeRecoveryContract.php';
require __DIR__.'/../../app/Services/Backup/AclRecoveryContract.php';
require __DIR__.'/../../app/Services/Backup/BackupRecoveryCandidate.php';
require __DIR__.'/../../app/Support/VaultMembership.php';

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
