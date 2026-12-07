<?php

namespace Tests\Unit;

use App\Support\Experimental\Documents\PreviewJobCandidate;
use App\Support\Experimental\Documents\XlsxGridCandidate;
use App\Support\Experimental\Documents\XlsxPackageCandidate;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\XlsxCandidateFixture;

class XlsxGridCandidateTest extends TestCase
{
    private const ID = '9e81d3a1-8c68-43bc-bd62-f5af1069be1b';

    private function grid(): XlsxGridCandidate
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx-grid-');
        try {
            $this->assertTrue(XlsxCandidateFixture::write($path));
            $parsed = XlsxPackageCandidate::inspect($path);
            $this->assertNotNull($parsed);

            return XlsxGridCandidate::fromParsed($parsed, 1, self::ID, 2, 'policy-1');
        } finally {
            unlink($path);
        }
    }

    private function job(XlsxGridCandidate $grid): PreviewJobCandidate
    {
        $key = $grid->key();
        $lease = str_repeat('a', 64);

        return PreviewJobCandidate::pending($key, 7, 3, 2)
            ->start($key, 7, 3, true, true, true, $lease)
            ->complete($lease, $key, 7, 3, true, true, true, $grid->hash, true, true, true);
    }

    public function test_visible_tabs_and_bounded_sparse_pages(): void
    {
        $grid = $this->grid();
        $job = $this->job($grid);
        $this->assertSame([['name' => 'Vendas', 'rows' => 51, 'cols' => 11], ['name' => 'Resumo', 'rows' => 1, 'cols' => 1]], $grid->tabs($job, 7, 3, true, true, true));
        $page = $grid->page($job, 7, 3, true, true, true, 0, 1, 2, 50, 2);
        $this->assertSame([2, 3], array_column($page['cells'], 'col'));
        $this->assertSame([], $grid->page($job, 7, 3, true, true, true, 0, 2, 1, 49, 11)['cells']);
        $this->assertSame('7', $grid->page($job, 7, 3, true, true, true, 0, 51, 1, 50, 20)['cells'][0]['value']);
        foreach ([[2, 1, 1, 1, 1], [0, 0, 1, 1, 1], [0, 1, 1, 51, 1], [0, 1, 1, 1, 21], [0, PHP_INT_MAX, 1, 1, 1]] as $args) {
            $this->assertNull($grid->page($job, 7, 3, true, true, true, ...$args));
        }
    }

    public function test_every_page_revalidates_scope_generation_original_and_output_hash(): void
    {
        $grid = $this->grid();
        $job = $this->job($grid);
        foreach ([[8, 3, true, true, true], [7, 4, true, true, true], [7, 3, false, true, true], [7, 3, true, false, true], [7, 3, true, true, false]] as $access) {
            $this->assertNull($grid->tabs($job, ...$access));
            $this->assertNull($grid->page($job, ...[...$access, 0, 1, 1, 1, 1]));
        }
        $wrong = PreviewJobCandidate::pending($grid->key(), 7, 3, 2);
        $this->assertNull($grid->tabs($wrong, 7, 3, true, true, true));
        $lease = str_repeat('a', 64);
        $wrong = $wrong->start($grid->key(), 7, 3, true, true, true, $lease)
            ->complete($lease, $grid->key(), 7, 3, true, true, true, str_repeat('b', 64), true, true, true);
        $this->assertNull($grid->tabs($wrong, 7, 3, true, true, true));
    }
}
