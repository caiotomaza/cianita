<?php
require __DIR__.'/../../app/Support/NoteReference.php';
require __DIR__.'/../../app/Support/Experimental/Knowledge/AttachmentReferenceIndex.php';
use App\Support\Experimental\Knowledge\AttachmentReferenceIndex as Index;
$a = '00000000-0000-4000-8000-000000000001';
$b = '00000000-0000-4000-8000-000000000002';
$c = '00000000-0000-4000-8000-000000000003';
$index = new Index([
    ['id' => $a, 'path' => 'Anexos/Foto 1.png'],
    ['id' => $b, 'path' => 'Outros/Foto 1.png'],
    ['id' => $c, 'path' => 'Anexos/Manual.pdf'],
], 'Notas/Subpasta');
$checks = [
    ['Anexos/Foto 1.png', 'embed', $a],
    ['Outros/Foto 1.png', 'embed', $b],
    ['Foto 1.png', 'embed', null],
    ['../../Anexos/Foto%201.png', 'markdown-image', $a],
    ['../../../Anexos/Foto%201.png', 'markdown-image', null],
    ['../../Anexos/Foto%25201.png', 'markdown-image', null],
    ['../Anexos/Foto 1.png', 'embed', null],
    ['Manual.pdf', 'document', $c],
    ['Anexos/Manual.pdf', 'document', $c],
    ['Manual.pdf', 'embed', null],
    ['https://example.test/Foto.png', 'markdown-image', null],
    ['//example.test/Foto.png', 'markdown-image', null],
    ['%2Fetc/Foto.png', 'markdown-image', null],
    ['file:///etc/Foto.png', 'markdown-image', null],
    ['Anexos/Foto 1.png?x=1', 'embed', null],
    ['Anexos/Foto 1.png#x', 'embed', null],
    ['Anexos\\Foto 1.png', 'embed', null],
    ['Ausente.png', 'embed', null],
    ['Anexos/Foo.svg', 'embed', null],
];
foreach ($checks as $i => [$path, $kind, $expected]) {
    if ($index->resolve($path, $kind) !== $expected) { throw new RuntimeException('Caso '.($i + 1).' falhou'); }
}
echo count($checks)." verificações de resolução aprovadas\n";
