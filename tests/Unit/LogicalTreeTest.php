<?php

namespace Tests\Unit;

use App\Services\Notes\FolderNames;
use App\Support\Experimental\Knowledge\LogicalTree;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LogicalTreeTest extends TestCase
{
    public function test_operational_key_is_nfc_and_casefolded_without_losing_display_name(): void
    {
        $this->assertSame('Café', FolderNames::normalize("Cafe\u{0301}"));
        $this->assertSame(FolderNames::key('Straße'), FolderNames::key('STRASSE'));
        $this->assertSame(FolderNames::key('CAFÉ'), FolderNames::key("Cafe\u{0301}"));
        $this->assertNull(FolderNames::key('../x'));
        $this->assertNull(FolderNames::key(str_repeat('é', 121)));
        $this->assertNotSame(FolderNames::key('Cafe'), FolderNames::key('Café'));
    }

    public static function segments(): array
    {
        return [
            'ASCII' => ['Projetos', 64, 'Projetos'],
            'Unicode NFC' => ["Cafe\u{0301}", 64, 'Café'],
            'internal spaces' => ['Minhas notas', 64, 'Minhas notas'],
            'byte boundary' => ['é', 2, 'é'],
            'byte overflow' => ['é', 1, null],
            'invalid limit' => ['a', 0, null],
            'empty' => ['', 64, null],
            'dot' => ['.', 64, null],
            'dot dot' => ['..', 64, null],
            'slash' => ['a/b', 64, null],
            'backslash' => ['a\\b', 64, null],
            'absolute' => ['/tmp', 64, null],
            'drive' => ['C:', 64, null],
            'NUL' => ["a\0b", 64, null],
            'control' => ["a\nb", 64, null],
            'bidi control' => ["a\u{202E}b", 64, null],
            'invalid UTF8' => ["\xFF", 64, null],
            'leading space' => [' a', 64, null],
            'trailing space' => ['a ', 64, null],
            'trailing dot' => ['a.', 64, null],
            'device' => ['CON.txt', 64, null],
            'device upper' => ['LPT1', 64, null],
            'device superscript' => ['COM²', 64, null],
            'encoded slash' => ['a%2fb', 64, null],
            'wildcard' => ['a*', 64, null],
            'quote' => ['a"b', 64, null],
        ];
    }

    #[DataProvider('segments')]
    public function test_segment_candidate(string $name, int $limit, ?string $expected): void
    {
        $this->assertSame($expected, LogicalTree::segment($name, $limit));
    }

    private static function folder(int $id, ?int $parent, string $name, int $vault = 7): array
    {
        return ['id' => $id, 'vault_id' => $vault, 'parent_id' => $parent, 'name' => $name];
    }

    public function test_paths_are_relative_normalized_and_independent_of_input_order(): void
    {
        $folders = [self::folder(3, 1, "Cafe\u{0301}"), self::folder(2, null, 'Outro'), self::folder(1, null, 'Raiz')];
        $expected = [1 => 'Raiz', 2 => 'Outro', 3 => 'Raiz/Café'];
        $this->assertSame($expected, LogicalTree::paths(7, $folders, 3, 2, 32, 32));
        $this->assertSame($expected, LogicalTree::paths(7, array_reverse($folders), 3, 2, 32, 32));
        $this->assertSame([], LogicalTree::paths(7, [], 1, 1, 1, 1));
    }

    public static function invalidTrees(): array
    {
        return [
            'root case collision' => [[self::folder(1, null, 'Raiz'), self::folder(2, null, 'RAIZ')]],
            'sibling NFC collision' => [[self::folder(1, null, 'A'), self::folder(2, 1, 'Café'), self::folder(3, 1, "Cafe\u{0301}")]],
            'case fold collision' => [[self::folder(1, null, 'Straße'), self::folder(2, null, 'STRASSE')]],
            'self cycle' => [[self::folder(1, 1, 'A')]],
            'two node cycle' => [[self::folder(1, 2, 'A'), self::folder(2, 1, 'B')]],
            'orphan' => [[self::folder(1, 9, 'A')]],
            'foreign scope' => [[self::folder(1, null, 'A'), self::folder(2, 1, 'B', 8)]],
            'foreign parent' => [[self::folder(1, null, 'A', 8), self::folder(2, 1, 'B')]],
            'duplicate ID' => [[self::folder(1, null, 'A'), self::folder(1, null, 'B')]],
            'invalid root marker' => [[self::folder(1, 0, 'A')]],
            'invalid ID' => [[self::folder(0, null, 'A')]],
            'unsafe segment' => [[self::folder(1, null, '../A')]],
            'missing parent key' => [[['id' => 1, 'vault_id' => 7, 'name' => 'A']]],
            'non-list input' => [[5 => self::folder(1, null, 'A')]],
        ];
    }

    #[DataProvider('invalidTrees')]
    public function test_invalid_tree_fails_as_a_whole(array $folders): void
    {
        $this->assertNull(LogicalTree::paths(7, $folders, 20, 20, 64, 256));
    }

    public function test_same_name_in_different_parents_is_valid(): void
    {
        $folders = [self::folder(1, null, 'A'), self::folder(2, null, 'B'), self::folder(3, 1, 'X'), self::folder(4, 2, 'x')];
        $this->assertSame([1 => 'A', 2 => 'B', 3 => 'A/X', 4 => 'B/x'], LogicalTree::paths(7, $folders, 4, 2, 1, 3));
    }

    public function test_limits_and_note_scope_are_explicit(): void
    {
        $folders = [self::folder(1, null, 'A'), self::folder(2, 1, 'é')];
        $this->assertNull(LogicalTree::paths(7, $folders, 1, 2, 2, 4));
        $this->assertNull(LogicalTree::paths(7, $folders, 2, 1, 2, 4));
        $this->assertNull(LogicalTree::paths(7, $folders, 2, 2, 1, 4));
        $this->assertNull(LogicalTree::paths(7, $folders, 2, 2, 2, 3));
        $this->assertNull(LogicalTree::paths(0, $folders, 2, 2, 2, 4));
        $paths = LogicalTree::paths(7, $folders, 2, 2, 2, 4);
        $this->assertSame([1 => 'A', 2 => 'A/é'], $paths);
        $this->assertTrue(LogicalTree::noteParentCandidate(7, 7, null, $folders, 2, 2, 2, 4));
        $this->assertTrue(LogicalTree::noteParentCandidate(7, 7, 2, $folders, 2, 2, 2, 4));
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 8, 2, $folders, 2, 2, 2, 4));
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 7, 9, $folders, 2, 2, 2, 4));
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 7, null, $folders, 1, 2, 2, 4));
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 7, 0, $folders, 2, 2, 2, 4));
    }

    public function test_note_parent_revalidates_folder_scope_even_for_matching_id(): void
    {
        $foreignFolders = [self::folder(1, null, 'A', 8)];
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 7, 1, $foreignFolders, 1, 1, 1, 1));
        $this->assertFalse(LogicalTree::noteParentCandidate(7, 7, null, $foreignFolders, 1, 1, 1, 1));
        $this->assertTrue(LogicalTree::noteParentCandidate(7, 7, null, [], 1, 1, 1, 1));
    }

    public static function audiences(): array
    {
        return [
            'same unordered' => [7, 7, [1 => 'owner', 2 => 'viewer'], [2 => 'viewer', 1 => 'owner'], true],
            'cross vault' => [7, 8, [1 => 'owner'], [1 => 'owner'], false],
            'new reader' => [7, 7, [1 => 'owner'], [1 => 'owner', 2 => 'viewer'], false],
            'lost reader' => [7, 7, [1 => 'owner', 2 => 'viewer'], [1 => 'owner'], false],
            'changed role' => [7, 7, [1 => 'owner', 2 => 'viewer'], [1 => 'owner', 2 => 'editor'], false],
            'different owner' => [7, 7, [1 => 'owner'], [2 => 'owner'], false],
            'unknown audience' => [7, 7, null, null, false],
            'empty audience' => [7, 7, [], [], false],
            'invalid role' => [7, 7, [1 => 'owner', 2 => 'manager'], [1 => 'owner', 2 => 'manager'], false],
            'no owner' => [7, 7, [1 => 'viewer'], [1 => 'viewer'], false],
            'two owners' => [7, 7, [1 => 'owner', 2 => 'owner'], [1 => 'owner', 2 => 'owner'], false],
            'invalid principal' => [7, 7, [0 => 'owner'], [0 => 'owner'], false],
        ];
    }

    #[DataProvider('audiences')]
    public function test_audience_comparison_is_not_an_authorization_grant(int $source, int $target, ?array $before, ?array $after, bool $expected): void
    {
        $this->assertSame($expected, LogicalTree::sameAudienceCandidate($source, $target, $before, $after));
    }
}
