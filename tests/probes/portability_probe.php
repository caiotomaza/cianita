<?php

use App\Support\Experimental\Portability\PortableVaultCandidate as Vault;

require dirname(__DIR__, 2).'/vendor/autoload.php';

if (getenv('CI') !== 'true' || getenv('CIANITA_PORTABILITY_LAB') !== '1' || $argc !== 3) {
    exit(2);
}

$fixture = [
    ['path' => 'Redes/Café.md', 'kind' => 'file', 'bytes' => "---\r\ntags: [rede]\r\n---\r\n[[Outra]]\r\n![foto](../foto.png)  \r\n"],
    ['path' => 'Outra.md', 'kind' => 'file', 'bytes' => ''],
    ['path' => 'foto.png', 'kind' => 'file', 'bytes' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII=')],
    ['path' => 'Vazia', 'kind' => 'directory', 'bytes' => ''],
];

if ($argv[1] === 'write') {
    $zip = new ZipArchive;
    if ($zip->open($argv[2], ZipArchive::CREATE | ZipArchive::EXCL) !== true
        || ! Vault::populate($zip, $fixture, 16, 65536) || ! $zip->close()) {
        exit(1);
    }
} elseif ($argv[1] === 'verify') {
    $result = Vault::inspect($argv[2], 65536, 65536, 16, 100);
    if ($result === null || $result['manifest'] !== Vault::manifest($fixture, 16, 65536)) {
        exit(1);
    }
} else {
    exit(2);
}

echo "Portabilidade de fixture: OK\n";
