<?php

namespace Tests\Unit;

use App\Support\Experimental\Search\DocumentTextCandidate as Text;
use PHPUnit\Framework\TestCase;

class DocumentTextCandidateTest extends TestCase
{
    private static function source(string $format = 'pdf'): array
    {
        return [
            'id' => '00000000-0000-4000-8000-000000000001', 'vault_id' => 1, 'version' => 1,
            'sha256' => str_repeat('a', 64), 'source_sha256' => str_repeat($format === 'docx' ? 'b' : 'a', 64),
            'format' => $format, 'renderer' => $format === 'xlsx' ? 'xlsx-grid-v1' : 'pdfjs-6.5.438',
            'policy' => 'lab-v1', 'state' => 'committed',
        ];
    }

    private static function envelope(array $source, array $payload): array
    {
        return ['key' => Text::key($source), 'source_sha256' => $source['source_sha256'], 'payload' => $payload];
    }

    public function test_pdf_text_and_image_only_have_distinct_states_without_ocr(): void
    {
        $source = self::source();
        $result = Text::project($source, self::envelope($source, ['Café <script> & texto', 'Segunda página']), true, true, true);
        $this->assertSame('ready', $result['state']);
        $this->assertStringContainsString('cafe', $result['text_fold']);
        $this->assertStringNotContainsString('<script>', $result['snippet']);
        $this->assertStringContainsString('‹script›', $result['snippet']);
        $empty = Text::project($source, self::envelope($source, [' ', '']), true, true, true);
        $this->assertSame('no_text', $empty['state']);
        $this->assertSame('', $empty['snippet']);
    }

    public function test_docx_output_is_bound_to_original_and_derived_version(): void
    {
        $source = self::source('docx');
        $output = self::envelope($source, ['Texto tabela']);
        $this->assertSame('ready', Text::project($source, $output, true, true, true)['state']);
        foreach (['version' => 2, 'sha256' => str_repeat('c', 64), 'source_sha256' => str_repeat('d', 64), 'policy' => 'lab-v2', 'vault_id' => 2, 'state' => 'quarantined', 'renderer' => 'unknown'] as $field => $value) {
            $this->assertNull(Text::project(array_replace($source, [$field => $value]), $output, true, true, true));
        }
        $this->assertNull(Text::project($source, array_replace($output, ['source_sha256' => str_repeat('c', 64)]), true, true, true));
    }

    public function test_rejects_unapproved_source_revocation_or_unverified_executor(): void
    {
        $source = self::source();
        $output = self::envelope($source, ['Texto sintético']);
        foreach ([[false, true, true], [true, false, true], [true, true, false]] as $gates) {
            $this->assertNull(Text::project($source, $output, ...$gates));
        }
        $this->assertNull(Text::key(array_replace($source, ['source_sha256' => str_repeat('b', 64)])));
    }

    public function test_workbook_indexes_only_parser_visible_non_formula_values(): void
    {
        $source = self::source('xlsx');
        $cell = static fn (string $kind, ?string $value, bool $cached): array => ['row' => 1, 'col' => 1, 'kind' => $kind, 'value' => $value, 'cached' => $cached];
        $parsed = ['renderer' => 'xlsx-grid-v1', 'sha256' => $source['sha256'], 'sheets' => [
            ['name' => 'Nome não indexado', 'rows' => 1, 'cols' => 4, 'cells' => [
                $cell('text', 'Receita visível', false), $cell('number', '123', false),
                $cell('text', 'CACHE_SENTINELA', true), $cell('missing_cache', null, false),
            ]],
        ]];
        $result = Text::project($source, self::envelope($source, $parsed), true, true, true);
        $this->assertSame("receita visivel\n123", $result['text_fold']);
        $this->assertStringNotContainsString('CACHE_SENTINELA', $result['snippet']);
        $parsed['sheets'][0]['state'] = 'hidden';
        $this->assertNull(Text::project($source, self::envelope($source, $parsed), true, true, true));
    }

    public function test_limits_reject_entire_projection_and_invalid_unicode(): void
    {
        $this->assertSame(str_repeat('a', Text::MAX_BYTES - 1), Text::pages([str_repeat('a', Text::MAX_BYTES - 1)]));
        $this->assertNull(Text::pages([str_repeat('a', Text::MAX_BYTES)]));
        $this->assertNull(Text::pages([str_repeat('a', 40000), str_repeat('b', 30000)]));
        $this->assertNull(Text::pages(array_fill(0, 33, 'a')));
        $this->assertNull(Text::pages(["a\0b"]));
        $this->assertNull(Text::pages(["\xff"]));
        $this->assertNull(Text::pages([['text' => 'a']]));
        $this->assertNull(Text::pages([]));
    }

    public function test_capacity_refuses_saturation_and_integer_overflow_without_mutation(): void
    {
        $this->assertTrue(Text::admit(0, 0, 100, 1, 100));
        $this->assertFalse(Text::admit(1, 0, 1, 1, 100));
        $this->assertFalse(Text::admit(0, 99, 2, 1, 100));
        $this->assertFalse(Text::admit(0, PHP_INT_MAX, PHP_INT_MAX, 1, PHP_INT_MAX));
        $this->assertFalse(Text::admit(-1, 0, 1, 1, 100));
        $this->assertFalse(Text::admit(0, 0, 0, 1, 100));
    }
}
