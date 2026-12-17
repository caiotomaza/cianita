<?php

namespace Tests\Unit;

use App\Support\Experimental\Access\AclCandidate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AclCandidateTest extends TestCase
{
    private static function grant(string $role, ?int $folder = null, string $type = 'user', int $principal = 2, array $delegated = [], int $vault = 7): array
    {
        return ['vault_id' => $vault, 'folder_id' => $folder, 'principal_type' => $type, 'principal_id' => $principal, 'role' => $role, 'delegated' => $delegated];
    }

    private static function chain(): array
    {
        return [
            ['id' => 10, 'vault_id' => 7, 'parent_id' => null],
            ['id' => 11, 'vault_id' => 7, 'parent_id' => 10],
        ];
    }

    public static function matrix(): array
    {
        $edit = ['archive', 'create', 'download', 'read', 'restore', 'write'];

        return [
            'P' => [1, [], ['archive', 'create', 'delete-vault', 'download', 'export', 'import', 'read', 'restore', 'share', 'transfer', 'write']],
            'A without delegation' => [2, [self::grant('admin')], $edit],
            'A with explicit delegation' => [2, [self::grant('admin', null, 'user', 2, ['share', 'import', 'export'])], ['archive', 'create', 'download', 'export', 'import', 'read', 'restore', 'share', 'write']],
            'E' => [2, [self::grant('editor')], $edit],
            'L' => [2, [self::grant('viewer')], ['download', 'read']],
            'I without content grant' => [2, [], []],
            'unrelated direct grant' => [2, [self::grant('editor', null, 'user', 3)], []],
        ];
    }

    #[DataProvider('matrix')]
    public function test_proposed_content_matrix(int $actor, array $grants, array $expected): void
    {
        $this->assertSame($expected, AclCandidate::resolve(7, 1, $actor, true, null, [], [], $grants));
    }

    public function test_inheritance_does_not_expose_parent_or_sibling(): void
    {
        $grants = [self::grant('viewer', 11)];
        $this->assertSame(['download', 'read'], AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [], $grants));
        $this->assertSame([], AclCandidate::resolve(7, 1, 2, true, 10, [self::chain()[0]], [], $grants));
        $this->assertSame([], AclCandidate::resolve(7, 1, 2, true, null, [], [], $grants));
        $sibling = [self::chain()[0], ['id' => 12, 'vault_id' => 7, 'parent_id' => 10]];
        $this->assertSame([], AclCandidate::resolve(7, 1, 2, true, 12, $sibling, [], $grants));
        $this->assertSame(['download', 'read'], AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [], [self::grant('viewer', 10)]));
    }

    public function test_group_revocation_and_inactive_account(): void
    {
        $grants = [self::grant('editor', 10, 'group', 3)];
        $this->assertContains('write', AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [3], $grants));
        $this->assertSame([], AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [], $grants));
        $this->assertSame([], AclCandidate::resolve(7, 1, 2, false, 11, self::chain(), [3], $grants));
        $this->assertSame([], AclCandidate::resolve(7, 1, 1, false, null, [], [], []));
    }

    public function test_union_does_not_invent_delegation_or_owner_capabilities(): void
    {
        $grants = [self::grant('admin', 10), self::grant('editor', null, 'group', 3), self::grant('viewer')];
        $this->assertSame(['archive', 'create', 'download', 'read', 'restore', 'write'], AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [3], $grants));
        $grants[] = self::grant('admin', 10, 'user', 2, ['share']);
        $this->assertContains('share', AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [3], $grants));
        $this->assertNotContains('share', AclCandidate::resolve(7, 1, 2, true, null, [], [3], $grants));
        $this->assertNotContains('export', AclCandidate::resolve(7, 1, 1, true, 11, self::chain(), [], []));
    }

    public static function invalidGrants(): array
    {
        return [
            'foreign' => [self::grant('viewer', null, 'user', 2, [], 8)],
            'owner grant' => [self::grant('owner')],
            'instance role' => [self::grant('instance')],
            'editor delegation' => [self::grant('editor', null, 'user', 2, ['share'])],
            'admin transfer' => [self::grant('admin', null, 'user', 2, ['transfer'])],
            'folder export' => [self::grant('admin', 10, 'user', 2, ['export'])],
            'unknown principal' => [self::grant('viewer', null, 'instance')],
            'zero principal' => [self::grant('viewer', null, 'user', 0)],
            'zero folder' => [self::grant('viewer', 0)],
        ];
    }

    #[DataProvider('invalidGrants')]
    public function test_invalid_grant_fails_closed(array $grant): void
    {
        $this->assertNull(AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [], [$grant]));
    }

    public function test_invalid_chain_and_group_snapshot_fail_closed(): void
    {
        $chain = self::chain();
        $chain[1]['vault_id'] = 8;
        $this->assertNull(AclCandidate::resolve(7, 1, 2, true, 11, $chain, [], []));
        $chain = self::chain();
        $chain[1]['parent_id'] = 99;
        $this->assertNull(AclCandidate::resolve(7, 1, 2, true, 11, $chain, [], []));
        $this->assertNull(AclCandidate::resolve(7, 1, 2, true, 10, self::chain(), [], []));
        $this->assertNull(AclCandidate::resolve(7, 1, 2, true, 11, self::chain(), [3, 3], []));
        $this->assertNull(AclCandidate::resolve(7, 1, 0, true, null, [], [], []));
    }

    public function test_audience_comparison_rejects_scope_and_capability_changes(): void
    {
        $before = [1 => ['read', 'write'], 2 => ['read']];
        $this->assertTrue(AclCandidate::sameAudience(7, 7, $before, [2 => ['read'], 1 => ['write', 'read']]));
        $this->assertFalse(AclCandidate::sameAudience(7, 8, $before, $before));
        $this->assertFalse(AclCandidate::sameAudience(7, 7, $before, [1 => ['read', 'write']]));
        $this->assertFalse(AclCandidate::sameAudience(7, 7, $before, [1 => ['read', 'write'], 2 => ['read', 'write']]));
        $this->assertFalse(AclCandidate::sameAudience(7, 7, [], []));
        $this->assertFalse(AclCandidate::sameAudience(7, 7, [1 => ['unknown']], [1 => ['unknown']]));
    }
}
