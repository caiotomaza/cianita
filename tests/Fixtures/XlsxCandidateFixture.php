<?php

namespace Tests\Fixtures;

use ZipArchive;

final class XlsxCandidateFixture
{
    public const S = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public const CT = 'http://schemas.openxmlformats.org/package/2006/content-types';

    public static function parts(): array
    {
        $types = '<Types xmlns="'.self::CT.'"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        foreach (['workbook.xml' => 'sheet.main', 'sharedStrings.xml' => 'sharedStrings', 'styles.xml' => 'styles',
            'worksheets/sheet1.xml' => 'worksheet', 'worksheets/sheet2.xml' => 'worksheet',
            'worksheets/sheet3.xml' => 'worksheet', 'worksheets/sheet4.xml' => 'worksheet'] as $path => $type) {
            $types .= '<Override PartName="/xl/'.$path.'" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.'.$type.'+xml"/>';
        }
        $links = '<Relationships xmlns="'.self::REL.'">';
        for ($i = 1; $i <= 4; $i++) {
            $links .= '<Relationship Id="rId'.$i.'" Type="'.self::R.'/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $links .= '<Relationship Id="rId5" Type="'.self::R.'/sharedStrings" Target="sharedStrings.xml"/><Relationship Id="rId6" Type="'.self::R.'/styles" Target="styles.xml"/></Relationships>';

        return [
            '[Content_Types].xml' => $types.'</Types>',
            '_rels/.rels' => '<Relationships xmlns="'.self::REL.'"><Relationship Id="rId1" Type="'.self::R.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="'.self::S.'" xmlns:r="'.self::R.'"><workbookPr date1904="1"/><sheets><sheet name="Vendas" sheetId="1" r:id="rId1"/><sheet name="Oculta" sheetId="2" state="hidden" r:id="rId2"/><sheet name="Resumo" sheetId="3" state="visible" r:id="rId3"/><sheet name="Muito oculta" sheetId="4" state="veryHidden" r:id="rId4"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $links,
            'xl/sharedStrings.xml' => '<sst xmlns="'.self::S.'"><si><t>Café &amp; &lt;img src=x onerror=alert(1)&gt;</t></si><si><t>OCULTO_SENTINELA</t></si><si><t>UNUSED_SENTINELA</t></si></sst>',
            'xl/styles.xml' => '<styleSheet xmlns="'.self::S.'"><cellXfs count="2"><xf numFmtId="0"/><xf numFmtId="14"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => self::sheet('<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1"><v>12345678901234567890</v></c><c r="C1"><f>SUM(B1:B2)</f><v>99</v></c><c r="D1"><f>B1+1</f></c><c r="E1" t="b"><v>1</v></c><c r="F1" t="d"><v>2024-02-29</v></c><c r="G1" s="1"><v>60</v></c><c r="H1" t="e"><v>#DIV/0!</v></c><c r="I1" t="str"><f>1+1</f><v></v></c><c r="J1"/><c r="K1" t="inlineStr"><is><t>=1+1</t></is></c></row><row r="51"><c r="A51"><v>7</v></c></row>'),
            'xl/worksheets/sheet2.xml' => self::sheet('<row r="1"><c r="A1" t="s"><v>1</v></c></row>'),
            'xl/worksheets/sheet3.xml' => self::sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>Resumo visível</t></is></c></row>'),
            'xl/worksheets/sheet4.xml' => self::sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>VERY_HIDDEN_SENTINELA</t></is></c></row>'),
        ];
    }

    public static function sheet(string $rows): string
    {
        return '<worksheet xmlns="'.self::S.'"><sheetData>'.$rows.'</sheetData></worksheet>';
    }

    public static function write(string $path, array $changes = []): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        foreach (array_replace(self::parts(), $changes) as $name => $bytes) {
            if (! $zip->addFromString($name, $bytes)) {
                $zip->close();

                return false;
            }
        }

        return $zip->close();
    }
}
