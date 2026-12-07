<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\XlsxPackageCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\XlsxCandidateFixture as Fixture;

class XlsxPackageCandidateTest extends TestCase
{
    private function inspect(array $changes = []): ?array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx-unit-');
        try {
            $this->assertTrue(Fixture::write($path, $changes));
            $before = hash_file('sha256', $path);
            $result = XlsxPackageCandidate::inspect($path);
            $this->assertSame($before, hash_file('sha256', $path));
            if ($result !== null) {
                $this->assertSame($before, $result['sha256']);
            }

            return $result;
        } finally {
            unlink($path);
        }
    }

    public function test_visible_cells_use_stored_values_and_never_expose_formula_or_hidden_sheet(): void
    {
        $result = $this->inspect();
        $this->assertNotNull($result);
        $this->assertSame(['Vendas', 'Resumo'], array_column($result['sheets'], 'name'));
        $cells = $result['sheets'][0]['cells'];
        $this->assertSame('Café & <img src=x onerror=alert(1)>', $cells[0]['value']);
        $this->assertSame('12345678901234567890', $cells[1]['value']);
        $this->assertSame(['row' => 1, 'col' => 3, 'kind' => 'number', 'value' => '99', 'cached' => true], $cells[2]);
        $this->assertSame('missing_cache', $cells[3]['kind']);
        $this->assertNull($cells[3]['value']);
        $this->assertSame('boolean', $cells[4]['kind']);
        $this->assertSame('2024-02-29', $cells[5]['value']);
        $this->assertSame('date_serial_1904', $cells[6]['kind']);
        $this->assertSame('60', $cells[6]['value']);
        $this->assertSame('#DIV/0!', $cells[7]['value']);
        $this->assertSame('', $cells[8]['value']);
        $this->assertTrue($cells[8]['cached']);
        $this->assertSame('blank', $cells[9]['kind']);
        $this->assertSame('=1+1', $cells[10]['value']);
        $json = json_encode($result, JSON_THROW_ON_ERROR);
        foreach (['OCULTO_SENTINELA', 'VERY_HIDDEN_SENTINELA', 'UNUSED_SENTINELA', 'Muito oculta', 'SUM(B1:B2)', 'B1+1'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
    }

    public function test_epoch_1900_preserves_serial_including_fictitious_leap_day(): void
    {
        $parts = Fixture::parts();
        $result = $this->inspect(['xl/workbook.xml' => str_replace('date1904="1"', 'date1904="0"', $parts['xl/workbook.xml'])]);
        $this->assertSame('date_serial_1900', $result['sheets'][0]['cells'][6]['kind']);
        $this->assertSame('60', $result['sheets'][0]['cells'][6]['value']);
    }

    public static function rejected(): array
    {
        $p = Fixture::parts();
        $sheet = 'xl/worksheets/sheet1.xml';
        $hidden = 'xl/worksheets/sheet2.xml';

        return [
            'macro' => [['xl/vbaProject.bin' => 'synthetic']],
            'macro type' => [['[Content_Types].xml' => str_replace('sheet.main+xml', 'macroEnabled.main+xml', $p['[Content_Types].xml'])]],
            'XXE' => [[$sheet => '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'.$p[$sheet]]],
            'external relation' => [['xl/_rels/workbook.xml.rels' => str_replace('Target="worksheets/sheet1.xml"', 'Target="https://example.invalid/" TargetMode="External"', $p['xl/_rels/workbook.xml.rels'])]],
            'remote without flag' => [['xl/_rels/workbook.xml.rels' => str_replace('worksheets/sheet1.xml', 'file:///etc/passwd', $p['xl/_rels/workbook.xml.rels'])]],
            'DDE' => [[$sheet => str_replace('SUM(B1:B2)', 'DDE|synthetic!A1', $p[$sheet])]],
            'hyperlink formula' => [[$sheet => str_replace('SUM(B1:B2)', 'HYPERLINK("https://example.invalid/")', $p[$sheet])]],
            'external formula' => [[$sheet => str_replace('SUM(B1:B2)', '[external.xlsx]Sheet1!A1', $p[$sheet])]],
            'shared formula' => [[$sheet => str_replace('<f>SUM', '<f t="shared">SUM', $p[$sheet])]],
            'hidden hostile part' => [[$hidden => str_replace('<v>1</v>', '<f>WEBSERVICE("https://example.invalid/")</f><v>1</v>', $p[$hidden])]],
            'bad state' => [['xl/workbook.xml' => str_replace('state="hidden"', 'state="unknown"', $p['xl/workbook.xml'])]],
            'all hidden' => [['xl/workbook.xml' => str_replace(['sheetId="1"', 'state="visible"'], ['sheetId="1" state="hidden"', 'state="hidden"'], $p['xl/workbook.xml'])]],
            'duplicated coordinate' => [[$sheet => str_replace('r="B1"', 'r="A1"', $p[$sheet])]],
            'row mismatch' => [[$sheet => str_replace('r="B1"', 'r="B2"', $p[$sheet])]],
            'column limit' => [[$sheet => Fixture::sheet('<row r="1"><c r="DY1"><v>1</v></c></row>')]],
            'row limit' => [[$sheet => Fixture::sheet('<row r="2001"><c r="A2001"><v>1</v></c></row>')]],
            'huge cell' => [[$sheet => Fixture::sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>'.str_repeat('a', 1025).'</t></is></c></row>')]],
            'expansion bomb' => [[$sheet => str_repeat('a', 3 * 1024 * 1024)]],
            'invalid date' => [[$sheet => str_replace('2024-02-29', '2025-02-29', $p[$sheet])]],
            'wrong boolean' => [[$sheet => str_replace('t="b"><v>1', 't="b"><v>2', $p[$sheet])]],
            'bad string index' => [[$sheet => str_replace('t="s"><v>0', 't="s"><v>99', $p[$sheet])]],
            'nonfinite' => [[$sheet => str_replace('12345678901234567890', '1e999', $p[$sheet])]],
            'unknown style' => [[$sheet => str_replace('s="1"', 's="9"', $p[$sheet])]],
            'traversal' => [['../outside.xml' => '<x/>']],
            'unreferenced worksheet' => [['xl/worksheets/sheet9.xml' => $p[$sheet]]],
            'foreign namespace' => [[$sheet => str_replace(Fixture::S, 'http://example.invalid', $p[$sheet])]],
            'PI' => [[$sheet => '<?test dangerous?>'.$p[$sheet]]],
        ];
    }

    #[DataProvider('rejected')]
    public function test_rejects_unsupported_or_hostile_packages(array $changes): void
    {
        $this->assertNull($this->inspect($changes));
    }

    public function test_rejects_non_zip(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx-unit-');
        try {
            file_put_contents($path, 'not a zip');
            $this->assertNull(XlsxPackageCandidate::inspect($path));
        } finally {
            unlink($path);
        }
    }
}
