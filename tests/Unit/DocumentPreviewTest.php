<?php

namespace Tests\Unit;

use App\Services\Notes\DocumentPreview;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class DocumentPreviewTest extends TestCase
{
    public function test_office_views_are_text_and_do_not_evaluate_formulas(): void
    {
        foreach ([
            ['docx', 'word/document.xml', '<w:document xmlns:w="urn:w"><w:p><w:r><w:t>&lt;script&gt;</w:t></w:r></w:p></w:document>', '<script>'],
            ['xlsx', 'xl/worksheets/sheet1.xml', '<worksheet><sheetData><row><c r="A1"><f>HYPERLINK("https://example.invalid")</f><v>42</v></c></row></sheetData></worksheet>', 'A1: 42'],
            ['pptx', 'ppt/slides/slide1.xml', '<p:sld xmlns:p="urn:p" xmlns:a="urn:a"><a:p><a:r><a:t>Apresentação</a:t></a:r></a:p></p:sld>', 'Apresentação'],
        ] as [$ext, $member, $xml, $expected]) {
            $path = tempnam(sys_get_temp_dir(), 'cianita-office-');
            try {
                $zip = new ZipArchive;
                self::assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
                self::assertTrue($zip->addFromString($member, $xml));
                self::assertTrue($zip->close());
                $view = DocumentPreview::describe($path, 'Arquivo.'.$ext, 32 * 1024 * 1024);
                self::assertSame($expected, $view['sections'][0]['rows'][0][0]);
            } finally { @unlink($path); }
        }
    }

    public function test_xml_entities_are_not_expanded(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cianita-office-');
        try {
            $zip = new ZipArchive;
            self::assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addFromString('word/document.xml', '<!DOCTYPE d [<!ENTITY x SYSTEM "file:///etc/passwd">]><d><p><t>&x;</t></p></d>');
            $zip->close();
            self::assertSame('unavailable', DocumentPreview::describe($path, 'Arquivo.docx', 32 * 1024 * 1024)['kind']);
        } finally { @unlink($path); }
    }
}
