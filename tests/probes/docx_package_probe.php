<?php

// Adaptador exclusivo do ensaio de CI; caminhos são fixtures do laboratório.
use App\Support\Experimental\Documents\DocxConversionCandidate;
use App\Support\Experimental\Documents\DocxPackageCandidate;

if (getenv('CI') !== 'true') {
    exit(2);
}
foreach ([
    'Knowledge/LogicalTree.php',
    'Documents/OoxmlInventoryCandidate.php',
    'Documents/UploadCandidate.php',
    'Documents/PreviewJobCandidate.php',
    'Documents/DocxPackageCandidate.php',
    'Documents/DocxConversionCandidate.php',
] as $file) {
    require __DIR__.'/../../app/Support/Experimental/'.$file;
}
if (($argv[1] ?? '') === 'argv') {
    echo json_encode(DocxConversionCandidate::argv(), JSON_THROW_ON_ERROR);
    exit(0);
}
if (($argv[1] ?? '') === 'output' && isset($argv[2], $argv[3])) {
    $bytes = file_get_contents($argv[2], false, null, 0, 4 * 1024 * 1024 + 1);
    $result = $bytes === false ? null : DocxConversionCandidate::output($bytes, (int) $argv[3], 4 * 1024 * 1024, 8);
} elseif (($argv[1] ?? '') === 'inspect' && isset($argv[2])) {
    $result = DocxPackageCandidate::inspect($argv[2], 1024 * 1024, 2 * 1024 * 1024, 32, 100);
} else {
    exit(2);
}
if ($result === null) {
    exit(1);
}
echo json_encode($result, JSON_THROW_ON_ERROR);
