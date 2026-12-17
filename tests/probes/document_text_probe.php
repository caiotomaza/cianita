<?php

// Somente bridge de fixtures sintéticas; nenhuma saída de conteúdo ao log.
use App\Support\Experimental\Search\DocumentTextCandidate;

foreach ([
    'Documents/PreviewJobCandidate.php',
    'Search/SearchTextCandidate.php',
    'Search/DocumentTextCandidate.php',
] as $file) {
    require __DIR__.'/../../app/Support/Experimental/'.$file;
}

try {
    if (getenv('CI') !== 'true') {
        throw new RuntimeException;
    }
    $raw = stream_get_contents(STDIN, 4 * 1024 * 1024 + 1);
    if ($raw === false || strlen($raw) > 4 * 1024 * 1024) {
        throw new RuntimeException;
    }
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    $format = $data['format'];
    $source = [
        'id' => '00000000-0000-4000-8000-000000000001', 'vault_id' => 1, 'version' => 1,
        'sha256' => $data['original_hash'], 'source_sha256' => $data['source_hash'],
        'format' => $format, 'renderer' => $format === 'xlsx' ? 'xlsx-grid-v1' : 'pdfjs-6.5.438',
        'policy' => 'lab-v1', 'state' => 'committed',
    ];
    $result = DocumentTextCandidate::project($source, [
        'key' => DocumentTextCandidate::key($source), 'source_sha256' => $data['source_hash'], 'payload' => $data['payload'],
    ], true, $data['approved'] === true, true);
    if ($data['approved'] !== true) {
        if ($result !== null) {
            throw new RuntimeException;
        }
        exit(0);
    }
    if ($result === null || $result['state'] !== $data['expected']) {
        throw new RuntimeException;
    }
    foreach ($data['contains'] as $expected) {
        if (! str_contains($result['text_fold'], $expected)) {
            throw new RuntimeException;
        }
    }
    foreach ($data['excludes'] as $unexpected) {
        if (str_contains($result['text_fold'], $unexpected)) {
            throw new RuntimeException;
        }
    }
    if (str_contains($result['snippet'], '<') || str_contains($result['snippet'], '>')) {
        throw new RuntimeException;
    }
    echo "Projecao documental sintetica: OK\n";
} catch (Throwable) {
    fwrite(STDERR, "Projecao documental sintetica recusada.\n");
    exit(1);
}
