<?php

namespace Tests\Unit;

use App\Support\Experimental\Access\AclCandidate;
use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use App\Support\Experimental\Knowledge\NavigationCandidate;
use PHPUnit\Framework\TestCase;

class NavigationCandidateTest extends TestCase
{
    private const A = '00000000-0000-4000-8000-000000000001';

    private const B = '00000000-0000-4000-8000-000000000002';

    private const C = '00000000-0000-4000-8000-000000000003';

    private static function fixture(string $id, string $name, string $body): array
    {
        return [
            ['id' => $id, 'vault_id' => 7, 'version' => 1, 'title' => $name, 'path' => $name.'.md', 'sha256' => hash('sha256', $body), 'active' => true, 'editable' => false],
            ['vault_id' => 7, 'version' => 1, 'analysis' => MarkdownMetadataCandidate::analyze($body, true)],
        ];
    }

    public function test_graph_has_only_visible_nodes_and_unique_resolved_edges_without_global_metadata(): void
    {
        [$a, $ai] = self::fixture(self::A, 'Origem', "# Início\n[[Visível]] [[Visível]] [[Privada]]");
        [$b, $bi] = self::fixture(self::B, 'Visível', "[[Origem]]\n## Seção");
        [$c, $ci] = self::fixture(self::C, 'Privada', '[[Origem]]');
        $derived = [self::A => $ai, self::B => $bi, self::C => $ci];
        $view = NavigationCandidate::build(2, 7, self::A, [$a, $b], $derived, 2, 7, [self::A, self::C]);
        $this->assertSame(['vault_id', 'selected', 'nodes', 'edges', 'outline', 'favorites'], array_keys($view));
        $this->assertSame([['id' => self::A, 'version' => 1, 'title' => 'Origem'], ['id' => self::B, 'version' => 1, 'title' => 'Visível']], $view['nodes']);
        $this->assertSame([['from' => self::A, 'to' => self::B], ['from' => self::B, 'to' => self::A]], $view['edges']);
        $this->assertSame([self::A], $view['favorites']);
        $this->assertStringNotContainsString(self::C, json_encode($view, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('Privada', json_encode($view, JSON_THROW_ON_ERROR));
        $derived[self::C] = ['invalid private record'];
        $this->assertSame($view, NavigationCandidate::build(2, 7, self::A, [$a, $b], $derived, 2, 7, [self::A, self::C]));
        $this->assertNull(NavigationCandidate::build(2, 7, self::C, [$a, $b], $derived, 2, 7, []));
    }

    public function test_outline_uses_ast_not_fences_frontmatter_html_or_link_destinations(): void
    {
        $source = "---\ntitle: Fixture\n---\n# **Início** e `código`\n\nSubtítulo\n---------\n\n~~~md\n# Falso\n~~~\n\n### [rótulo](privado.md) ![oculto](foto.png)\n\n### Repetido\n### Repetido";
        $outline = MarkdownMetadataCandidate::analyze($source, true)['outline'];
        $this->assertSame([
            ['ordinal' => 0, 'level' => 1, 'text' => 'Início e código'],
            ['ordinal' => 1, 'level' => 2, 'text' => 'Subtítulo'],
            ['ordinal' => 2, 'level' => 3, 'text' => 'rótulo'],
            ['ordinal' => 3, 'level' => 3, 'text' => 'Repetido'],
            ['ordinal' => 4, 'level' => 3, 'text' => 'Repetido'],
        ], $outline);
        $this->assertArrayNotHasKey('outline', MarkdownMetadataCandidate::analyze($source));
        $this->assertNull(MarkdownMetadataCandidate::analyze('# <b>HTML</b>', true));
        $this->assertSame([], MarkdownMetadataCandidate::analyze('', true)['outline']);
        $this->assertNull(MarkdownMetadataCandidate::analyze(str_repeat("# Título\n", 129), true));
        $this->assertNull(MarkdownMetadataCandidate::analyze('# '.str_repeat('a', 257), true));
    }

    public function test_favorite_is_scoped_to_account_and_vault_and_does_not_delete_hidden_entries(): void
    {
        [$a, $ai] = self::fixture(self::A, 'Origem', '');
        [$b, $bi] = self::fixture(self::B, 'Outra', '');
        $visible = [$a, $b];
        $stored = [self::C];
        $this->assertSame([self::C, self::A], NavigationCandidate::favorite(2, 7, 2, 7, self::A, true, $visible, $stored));
        $this->assertSame([self::C], NavigationCandidate::favorite(2, 7, 2, 7, self::A, false, $visible, [self::C, self::A]));
        $this->assertSame([self::A], NavigationCandidate::favorite(2, 7, 2, 7, self::A, true, $visible, [self::A]));
        $this->assertNull(NavigationCandidate::favorite(2, 7, 3, 7, self::A, true, $visible, $stored));
        $this->assertNull(NavigationCandidate::favorite(2, 7, 2, 8, self::A, true, $visible, $stored));
        $this->assertNull(NavigationCandidate::favorite(2, 7, 2, 7, self::C, false, $visible, $stored));
        $this->assertNull(NavigationCandidate::favorite(2, 7, 2, 7, self::A, true, $visible, [self::C, self::C]));
        $derived = [self::A => $ai, self::B => $bi];
        $this->assertNull(NavigationCandidate::build(2, 7, self::A, $visible, $derived, 3, 7, [self::A]));
        $this->assertNull(NavigationCandidate::build(2, 7, self::A, $visible, $derived, 2, 8, [self::A]));
        $this->assertSame([], NavigationCandidate::build(3, 7, self::A, $visible, $derived, 3, 7, [])['favorites']);
    }

    public function test_group_candidate_filter_is_applied_before_graph_and_changes_after_revocation(): void
    {
        [$a, $ai] = self::fixture(self::A, 'Origem', '[[Privada]]');
        [$c, $ci] = self::fixture(self::C, 'Privada', '[[Origem]]');
        $grants = [
            ['vault_id' => 7, 'folder_id' => 1, 'principal_type' => 'user', 'principal_id' => 2, 'role' => 'viewer', 'delegated' => []],
            ['vault_id' => 7, 'folder_id' => 2, 'principal_type' => 'group', 'principal_id' => 9, 'role' => 'viewer', 'delegated' => []],
        ];
        $visible = static function (array $groups) use ($a, $c, $grants): array {
            $result = [];
            foreach ([1 => $a, 2 => $c] as $folder => $row) {
                $caps = AclCandidate::resolve(7, 1, 2, true, $folder, [['id' => $folder, 'vault_id' => 7, 'parent_id' => null]], $groups, $grants);
                if (in_array('read', $caps ?? [], true)) {
                    $result[] = $row;
                }
            }

            return $result;
        };
        $derived = [self::A => $ai, self::C => $ci];
        $before = NavigationCandidate::build(2, 7, self::A, $visible([9]), $derived, 2, 7, [self::C]);
        $this->assertCount(2, $before['nodes']);
        $this->assertCount(2, $before['edges']);
        $this->assertSame([self::C], $before['favorites']);
        $after = NavigationCandidate::build(2, 7, self::A, $visible([]), $derived, 2, 7, [self::C]);
        $this->assertCount(1, $after['nodes']);
        $this->assertSame([], $after['edges']);
        $this->assertSame([], $after['favorites']);
        $this->assertNull(NavigationCandidate::build(2, 7, self::C, $visible([]), $derived, 2, 7, [self::C]));
    }

    public function test_graph_above_old_corpus_limit_and_stale_snapshot_fail_closed(): void
    {
        $visible = [];
        $derived = [];
        for ($i = 1; $i <= 65; $i++) {
            $id = sprintf('00000000-0000-4000-8000-%012d', $i);
            [$row, $record] = self::fixture($id, 'Nota '.$i, '');
            $visible[] = $row;
            $derived[$id] = $record;
        }
        $this->assertCount(65, NavigationCandidate::build(2, 7, null, $visible, $derived, 2, 7, [])['nodes']);
        array_pop($visible);
        $this->assertCount(64, NavigationCandidate::build(2, 7, null, $visible, $derived, 2, 7, [])['nodes']);
        $this->assertNull(NavigationCandidate::favorite(2, 7, 2, 7, self::A, true, $visible, array_keys($derived)));
        $visible[0]['version'] = 2;
        $this->assertNull(NavigationCandidate::build(2, 7, null, $visible, $derived, 2, 7, []));
    }

    public function test_dense_graph_preserves_edges_above_old_budget(): void
    {
        $visible = [];
        $derived = [];
        $body = implode(' ', array_map(fn (int $i): string => '[[Nota '.$i.']]', range(1, 24)));
        for ($i = 1; $i <= 24; $i++) {
            $id = sprintf('00000000-0000-4000-8000-%012d', $i);
            [$row, $record] = self::fixture($id, 'Nota '.$i, $body);
            $visible[] = $row;
            $derived[$id] = $record;
        }
        $this->assertCount(576, NavigationCandidate::build(2, 7, null, $visible, $derived, 2, 7, [])['edges']);
    }
}
