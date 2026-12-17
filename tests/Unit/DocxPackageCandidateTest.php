<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\DocxPackageCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class DocxPackageCandidateTest extends TestCase
{
    private const TYPES = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>';

    private const RELS = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>';

    private const DOC = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Café</w:t></w:r></w:p></w:body></w:document>';

    private function inspect(array $changes = [], int $maxExpanded = 10000, int $maxEntries = 10, int $maxRatio = 100): ?array
    {
        $path = tempnam(sys_get_temp_dir(), 'docx-unit-');
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($path, ZipArchive::OVERWRITE));
            foreach (array_replace(['[Content_Types].xml' => self::TYPES, '_rels/.rels' => self::RELS, 'word/document.xml' => self::DOC], $changes) as $name => $bytes) {
                $this->assertTrue($zip->addFromString($name, $bytes));
            }
            $this->assertTrue($zip->close());
            $before = hash_file('sha256', $path);
            $result = DocxPackageCandidate::inspect($path, 100000, $maxExpanded, $maxEntries, $maxRatio);
            $this->assertSame($before, hash_file('sha256', $path));
            if ($result !== null) {
                $this->assertSame($before, $result['sha256']);
            }

            return $result;
        } finally {
            unlink($path);
        }
    }

    public function test_real_zip_and_xml_preserve_bytes_and_do_not_approve_publication(): void
    {
        $result = $this->inspect();
        $this->assertNotNull($result);
        $this->assertSame('candidate', $result['state']);
        $this->assertSame(0, $result['media']);
    }

    public static function rejected(): array
    {
        return [
            'macro part' => [['word/vbaProject.bin' => 'synthetic']],
            'macro content type' => [['[Content_Types].xml' => str_replace('wordprocessingml.document.main+xml', 'ms-word.document.macroEnabled.main+xml', self::TYPES)]],
            'traversal' => [['../outside.xml' => self::DOC]],
            'unknown part' => [['word/settings.xml' => '<settings/>']],
            'external relationship' => [['_rels/.rels' => str_replace('Target="word/document.xml"', 'Target="https://example.invalid/" TargetMode="External"', self::RELS)]],
            'external without flag' => [['_rels/.rels' => str_replace('word/document.xml', 'file:///etc/passwd', self::RELS)]],
            'XXE' => [['word/document.xml' => '<!DOCTYPE doc [<!ENTITY x SYSTEM "file:///etc/passwd">]>'.self::DOC]],
            'DDE field' => [['word/document.xml' => str_replace('<w:t>Café</w:t>', '<w:instrText>DDE synthetic</w:instrText>', self::DOC)]],
            'simple field' => [['word/document.xml' => str_replace('<w:p>', '<w:p><w:fldSimple w:instr="DDE synthetic"/>', self::DOC)]],
            'altChunk' => [['word/document.xml' => str_replace('<w:p>', '<w:p><w:altChunk/>', self::DOC)]],
            'namespace spoof' => [['word/document.xml' => str_replace('wordprocessingml/2006/main', 'unknown', self::DOC)]],
            'external base' => [['word/document.xml' => str_replace('<w:body>', '<w:body xml:base="https://example.invalid/">', self::DOC)]],
            'foreign processing instruction' => [['word/document.xml' => '<?evil test?>'.self::DOC]],
            'encoding mismatch' => [['word/document.xml' => '<?xml version="1.0" encoding="UTF-16"?>'.self::DOC]],
            'truncated XML' => [['word/document.xml' => substr(self::DOC, 0, -5)]],
            'image without relationship' => [['word/media/a.png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII=')]],
            'excessive nesting' => [['word/document.xml' => str_replace('<w:p>', str_repeat('<w:p>', 50), str_replace('</w:p>', str_repeat('</w:p>', 50), self::DOC))]],
        ];
    }

    #[DataProvider('rejected')]
    public function test_rejects_hostile_or_unsupported_package(array $changes): void
    {
        $this->assertNull($this->inspect($changes));
    }

    public function test_expansion_count_and_ratio_limits(): void
    {
        $this->assertNull($this->inspect([], 100, 10));
        $this->assertNull($this->inspect([], 10000, 2));
        $this->assertNull($this->inspect(['word/document.xml' => str_replace('Café', str_repeat('A', 5000), self::DOC)], 10000, 10, 2));
        $this->assertNull(DocxPackageCandidate::inspect('/nonexistent', 1000, 1000, 10, 100));
    }
}
