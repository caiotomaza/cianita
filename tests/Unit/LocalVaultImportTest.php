<?php

namespace Tests\Unit;

use App\Services\Notes\LocalVaultImport;
use PHPUnit\Framework\TestCase;

final class LocalVaultImportTest extends TestCase
{
    public function test_plan_preserves_paths_and_bytes_and_orders_parents(): void
    {
        $plan = LocalVaultImport::plan('Biblioteca', [
            ['path' => 'Pasta/Sub/Nota.md', 'kind' => 'file', 'bytes' => "# Texto\n"],
            ['path' => 'Vazia', 'kind' => 'directory', 'bytes' => ''],
        ]);
        self::assertNotNull($plan);
        self::assertSame(['Pasta', 'Vazia', 'Pasta/Sub'], $plan['folders']);
        self::assertSame([['parent' => 'Pasta/Sub', 'title' => 'Nota', 'body' => "# Texto\n"]], $plan['notes']);
    }

    public function test_unsafe_paths_collisions_and_non_markdown_are_rejected(): void
    {
        foreach (['../Nota.md', 'A/../Nota.md', 'CON.md', ' Nota.md', 'nota.pdf', 'a.md.md'] as $path) {
            self::assertNull(LocalVaultImport::plan('Cofre', [['path' => $path, 'kind' => 'file', 'bytes' => 'Texto']]));
        }
        self::assertNull(LocalVaultImport::plan('Cofre', [
            ['path' => 'Docs/A.md', 'kind' => 'file', 'bytes' => 'Texto'],
            ['path' => 'docs/B.md', 'kind' => 'file', 'bytes' => 'Texto'],
        ]));
    }
    public function test_mixed_plan_accepts_originals_and_markdown_above_one_megabyte(): void
    {
        $plan = LocalVaultImport::plan('Misto', [
            ['path' => 'Anexos/relatorio.docx', 'kind' => 'file', 'bytes' => 'original opaco'],
            ['path' => 'Nota.md', 'kind' => 'file', 'bytes' => str_repeat('x', 1200000)],
            ['path' => 'Anexos/planilha.xlsx', 'kind' => 'file', 'bytes' => 'original opaco'],
        ], false, 500, 5000000, true);
        self::assertNotNull($plan);
        self::assertSame(['Anexos'], $plan['folders']);
        self::assertFalse($plan['notes'][0]['markdown']);
        self::assertTrue($plan['notes'][1]['markdown']);
        self::assertSame(1200000, strlen($plan['notes'][1]['body']));
        self::assertSame('planilha.xlsx', $plan['notes'][2]['title']);
    }

    public function test_more_than_256_entries_and_four_mib_are_not_artificially_rejected(): void
    {
        $entries = [];
        for ($i = 0; $i < 300; $i++) {
            $entries[] = ['path' => 'Nota-'.$i.'.md', 'kind' => 'file', 'bytes' => str_repeat('Texto de teste. ', 1000)];
        }
        self::assertNotNull(LocalVaultImport::plan('Cofre', $entries, false, 500, 10 * 1024 * 1024));
        self::assertNull(LocalVaultImport::plan('Cofre', $entries, false, 500, 4 * 1024 * 1024));
    }
}
