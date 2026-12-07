<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\OoxmlInventoryCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OoxmlInventoryCandidateTest extends TestCase
{
    private static function entry(string $name, int $compressed = 10, int $expanded = 20): array
    {
        return ['name' => $name, 'compressed' => $compressed, 'expanded' => $expanded, 'encrypted' => false, 'symlink' => false, 'regular' => true];
    }

    private static function docx(): array
    {
        return [self::entry('[Content_Types].xml'), self::entry('_rels/.rels'), self::entry('word/document.xml')];
    }

    public function test_inventory_accepts_minimal_candidate_at_exact_limits_but_not_other_format(): void
    {
        $entries = self::docx();
        $this->assertTrue(OoxmlInventoryCandidate::accepts('docx', $entries, 3, 60, 2, 2));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('xlsx', $entries, 3, 60, 2, 2));
        $entries[2]['name'] = 'xl/workbook.xml';
        $this->assertTrue(OoxmlInventoryCandidate::accepts('xlsx', $entries, 3, 60, 2, 2));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('xlsx', $entries, 2, 60, 2, 2));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('xlsx', $entries, 3, 59, 2, 2));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('xlsx', $entries, 3, 60, 1, 2));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('xlsx', $entries, 3, 60, 2, 1));
    }

    public static function rejectedEntries(): array
    {
        return [
            'traversal' => [self::entry('../a.xml')],
            'absolute' => [self::entry('/a.xml')],
            'backslash' => [self::entry('word\\a.xml')],
            'duplicate' => [self::entry('WORD/DOCUMENT.XML')],
            'encoded' => [self::entry('word/%2e%2e/a.xml')],
            'macro' => [self::entry('word/vbaProject.bin')],
            'active x' => [self::entry('word/activeX/control.xml')],
            'embedded' => [self::entry('word/embeddings/a.xml')],
            'external links' => [self::entry('xl/externalLinks/externalLink1.xml')],
            'nested archive' => [self::entry('word/a.zip')],
            'unsupported svg' => [self::entry('word/a.svg')],
            'zero compressed' => [self::entry('word/a.xml', 0, 1)],
            'ratio fractional' => [self::entry('word/a.xml', 10, 101)],
            'bomb' => [self::entry('word/a.xml', 1, 10000)],
            'overflow' => [self::entry('word/a.xml', 1, PHP_INT_MAX)],
            'symlink' => [array_replace(self::entry('word/a.xml'), ['symlink' => true])],
            'encrypted' => [array_replace(self::entry('word/a.xml'), ['encrypted' => true])],
            'special file' => [array_replace(self::entry('word/a.xml'), ['regular' => false])],
            'directory' => [self::entry('word/a/')],
            'mixed format' => [self::entry('xl/workbook.xml')],
        ];
    }

    #[DataProvider('rejectedEntries')]
    public function test_rejects_hostile_inventory_entries(array $entry): void
    {
        $this->assertFalse(OoxmlInventoryCandidate::accepts('docx', [...self::docx(), $entry], 10, 1000, 10, 5));
    }

    public function test_missing_required_part_and_file_directory_collision_are_rejected(): void
    {
        $this->assertFalse(OoxmlInventoryCandidate::accepts('docx', array_slice(self::docx(), 0, 2), 10, 1000, 10, 5));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('docx', [...self::docx(), self::entry('word/document.xml/a.xml')], 10, 1000, 10, 5));
        $this->assertFalse(OoxmlInventoryCandidate::accepts('docx', [], 10, 1000, 10, 5));
    }
}
