<?php

namespace Tests\Unit;

use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use App\Support\Experimental\Knowledge\ReferenceGraphCandidate;
use PHPUnit\Framework\TestCase;

class ReferenceGraphCandidateTest extends TestCase
{
    private const A = '00000000-0000-4000-8000-000000000001';

    private const B = '00000000-0000-4000-8000-000000000002';

    private const C = '00000000-0000-4000-8000-000000000003';

    private const D = '00000000-0000-4000-8000-000000000004';

    private static function row(string $id, string $path, string $body, int $vault = 7, bool $editable = true): array
    {
        $analysis = MarkdownMetadataCandidate::analyze($body);

        return [
            ['id' => $id, 'vault_id' => $vault, 'version' => 2, 'path' => $path, 'sha256' => hash('sha256', $body), 'active' => true, 'editable' => $editable],
            ['vault_id' => $vault, 'version' => 2, 'analysis' => $analysis],
        ];
    }

    private static function fixture(): array
    {
        [$a, $ai] = self::row(self::A, 'Pasta/Origem.md', '[[Café]] [[Nome antigo]] [local](Cafe.md) [[Pasta/Café]] [[Ausente]] [fora](../Café.md) [url](https://example.test/a.md)');
        // O link relativo é ASCII; testa-se outra identidade sem eliminar Unicode.
        [$b, $bi] = self::row(self::B, "Pasta/Cafe\u{0301}.md", "---\naliases:\n  - Nome antigo\n---\n");
        [$c, $ci] = self::row(self::C, 'Pasta/Cafe.md', '[[Café]]');
        [$d, $di] = self::row(self::D, 'Privado/Café.md', '[[Pasta/Café]]');
        $derived = [self::A => $ai, self::B => $bi, self::C => $ci, self::D => $di];

        return [[$a, $b, $c], $derived, $d];
    }

    public function test_resolution_and_backlinks_only_use_current_visible_snapshot(): void
    {
        [$visible, $derived, $hidden] = self::fixture();
        $graph = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived);
        $this->assertNotNull($graph);
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 0));
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 1));
        $this->assertSame(['state' => 'resolved', 'id' => self::C], $graph->resolve(self::A, 2));
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 3));
        $this->assertSame(['state' => 'missing'], $graph->resolve(self::A, 4));
        $this->assertSame(['state' => 'blocked'], $graph->resolve(self::A, 5));
        $this->assertSame(['state' => 'blocked'], $graph->resolve(self::A, 6));
        $this->assertSame([self::A, self::C], $graph->backlinks(self::B));
        $this->assertSame([], $graph->backlinks(self::D));
        $this->assertSame(['state' => 'unavailable'], $graph->resolve(self::D, 0));

        $derived[self::D] = ['malformed private record'];
        $this->assertSame($graph->backlinks(self::B), ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived)->backlinks(self::B));
        $this->assertSame($graph->resolve(self::A, 0), ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived)->resolve(self::A, 0));
    }

    public function test_ambiguity_has_no_candidate_ids_and_revocation_changes_only_visible_result(): void
    {
        [$visible, $derived, $hidden] = self::fixture();
        $graph = ReferenceGraphCandidate::fromSnapshot(7, [...$visible, $hidden], $derived);
        $this->assertSame(['state' => 'ambiguous'], $graph->resolve(self::A, 0));
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 3));
        $this->assertSame([self::A, self::D], $graph->backlinks(self::B));
        $revoked = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived);
        $this->assertSame([self::A, self::C], $revoked->backlinks(self::B));
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $revoked->resolve(self::A, 0));
    }

    public function test_stale_missing_cross_scope_or_archived_visible_rows_fail_closed(): void
    {
        [$visible, $derived] = self::fixture();
        foreach (['version' => 3, 'sha256' => str_repeat('a', 64), 'vault_id' => 8, 'active' => false] as $key => $value) {
            $changed = $visible;
            $changed[1][$key] = $value;
            $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, $changed, $derived));
        }
        $bad = $derived;
        $bad[self::B]['vault_id'] = 8;
        $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, $visible, $bad));
        unset($derived[self::B]);
        $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived));
        $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, [...$visible, $visible[0]], $bad));
    }

    public function test_rename_preview_preserves_references_and_is_versioned_without_mutation(): void
    {
        [$visible, $derived] = self::fixture();
        $graph = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived);
        $preview = $graph->previewRename(self::B, 2, 'Outra/Nova.md');
        $this->assertNotNull($preview);
        $this->assertSame('Pasta/Café.md', $preview['before_path']);
        $this->assertSame('Outra/Nova.md', $preview['after_path']);
        $this->assertSame('preserve', $preview['reference_policy']);
        $this->assertSame([
            ['source_id' => self::A, 'ordinal' => 0, 'before' => ['state' => 'resolved', 'id' => self::B], 'after' => ['state' => 'missing']],
            ['source_id' => self::A, 'ordinal' => 3, 'before' => ['state' => 'resolved', 'id' => self::B], 'after' => ['state' => 'missing']],
            ['source_id' => self::C, 'ordinal' => 0, 'before' => ['state' => 'resolved', 'id' => self::B], 'after' => ['state' => 'missing']],
        ], $preview['impacts']);
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 0));
        $this->assertNull($graph->previewRename(self::B, 1, 'Outra/Nova.md'));
        $this->assertNull($graph->previewRename(self::B, 2, 'PASTA/CAFE.md'));
        $this->assertNull($graph->previewRename(self::B, 2, '../Nova.md'));
        $this->assertNull($graph->previewRename(self::D, 2, 'Outra/Nova.md'));
        $visible[1]['editable'] = false;
        $reader = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived);
        $this->assertNull($reader->previewRename(self::B, 2, 'Outra/Nova.md'));
        $this->assertSame([self::A, self::C], $reader->backlinks(self::B));
    }

    public function test_move_preview_detects_change_to_outgoing_relative_link(): void
    {
        [$visible, $derived] = self::fixture();
        $graph = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived);
        $preview = $graph->previewRename(self::A, 2, 'Outra/Origem.md');
        $this->assertSame([
            ['source_id' => self::A, 'ordinal' => 2, 'before' => ['state' => 'resolved', 'id' => self::C], 'after' => ['state' => 'missing']],
        ], $preview['impacts']);
    }

    public function test_path_collisions_and_alias_collision_never_pick_first_match(): void
    {
        [$visible, $derived] = self::fixture();
        [$row, $record] = self::row(self::D, 'Pasta/CAFÉ.md', "---\naliases:\n  - Nome antigo\n---\n");
        $derived[self::D] = $record;
        $graph = ReferenceGraphCandidate::fromSnapshot(7, [...$visible, $row], $derived);
        $this->assertSame(['state' => 'ambiguous'], $graph->resolve(self::A, 0));
        $this->assertSame(['state' => 'ambiguous'], $graph->resolve(self::A, 1));
        $this->assertSame(['state' => 'ambiguous'], $graph->resolve(self::A, 3));
    }

    public function test_fragment_and_unsafe_destinations_are_not_resolved(): void
    {
        [$a, $ai] = self::row(self::A, 'Origem.md', '[[Nota#secao]] [fragmento](Nota.md#secao) [query](Nota.md?x) [absoluto](/Nota.md) [encoded](%2e%2e/Nota.md) [normal](./Nota.md)');
        [$b, $bi] = self::row(self::B, 'Nota.md', '');
        $graph = ReferenceGraphCandidate::fromSnapshot(7, [$a, $b], [self::A => $ai, self::B => $bi]);
        $this->assertNotNull($graph);
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(['state' => 'blocked'], $graph->resolve(self::A, $i));
        }
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 5));
    }
    public function test_wiki_heading_requires_verified_unique_outline(): void
    {
        $body = "# Seção\n\n## Repetido\n\n## Repetido";
        [$a, $ai] = self::row(self::A, 'Origem.md', '[[Nota#Seção]] [[Nota#Repetido]] [[Nota#Ausente]] [[Nota#^bloco]]');
        [$b, $bi] = self::row(self::B, 'Nota.md', $body);
        $bi['analysis'] = MarkdownMetadataCandidate::analyze($body, true);
        $graph = ReferenceGraphCandidate::fromSnapshot(7, [$a, $b], [self::A => $ai, self::B => $bi]);
        $this->assertNotNull($graph);
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 0));
        for ($i = 1; $i <= 3; $i++) {
            $this->assertSame(['state' => 'blocked'], $graph->resolve(self::A, $i));
        }
    }

    public function test_partial_graph_never_guesses_aliases_and_preserves_verified_paths(): void
    {
        [$visible, $derived] = self::fixture();
        $derived[self::C]['analysis'] = null;
        $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived));
        $graph = ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived, true);
        $this->assertNotNull($graph);
        $this->assertCount(3, $graph->graph()['nodes']);
        $this->assertSame(['state' => 'unavailable'], $graph->resolve(self::A, 0));
        $this->assertSame(['state' => 'unavailable'], $graph->resolve(self::A, 1));
        $this->assertSame(['state' => 'resolved', 'id' => self::B], $graph->resolve(self::A, 3));
        $this->assertNull($graph->previewRename(self::A, 2, 'Outra.md'));
        $derived[self::C]['version'] = 3;
        $this->assertNull(ReferenceGraphCandidate::fromSnapshot(7, $visible, $derived, true));
    }
}
