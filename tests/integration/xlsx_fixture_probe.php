<?php

use Tests\Fixtures\XlsxCandidateFixture as Fixture;

require __DIR__.'/../Fixtures/XlsxCandidateFixture.php';
if (getenv('CI') !== 'true' || ! isset($argv[1], $argv[2])) {
    exit(2);
}
$parts = Fixture::parts();
$sheet = 'xl/worksheets/sheet1.xml';
$changes = match ($argv[1]) {
    'normal' => [],
    'macro' => ['xl/vbaProject.bin' => 'synthetic'],
    'xxe' => [$sheet => '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'.$parts[$sheet]],
    'remote' => ['xl/_rels/workbook.xml.rels' => str_replace('Target="worksheets/sheet1.xml"', 'Target="https://example.invalid/" TargetMode="External"', $parts['xl/_rels/workbook.xml.rels'])],
    'dde' => [$sheet => str_replace('SUM(B1:B2)', 'DDE|synthetic!A1', $parts[$sheet])],
    'bomb' => [$sheet => str_repeat('a', 3 * 1024 * 1024)],
    'large' => [$sheet => Fixture::sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>'.str_repeat('a', 1025).'</t></is></c></row>')],
    'traversal' => ['../outside.xml' => '<x/>'],
    default => null,
};
if ($changes === null || ! Fixture::write($argv[2], $changes)) {
    exit(2);
}
