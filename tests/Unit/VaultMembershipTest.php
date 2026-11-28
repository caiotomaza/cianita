<?php

namespace Tests\Unit;

use App\Support\VaultMembership;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VaultMembershipTest extends TestCase
{
    public static function membershipCases(): array
    {
        return [
            'viewer read' => ['view', 'viewer', true],
            'editor read' => ['view', 'editor', true],
            'viewer write' => ['update', 'viewer', false],
            'editor write' => ['update', 'editor', true],
            'admin instance read' => ['view', 'admin', false],
            'admin instance write' => ['update', 'admin', false],
            'fake owner' => ['view', 'owner', false],
            'unknown role' => ['view', 'unknown', false],
            'empty role' => ['view', '', false],
            'case variant' => ['view', 'EDITOR', false],
            'trailing space' => ['view', 'viewer ', false],
            'delete' => ['delete', 'editor', false],
            'manage members' => ['manage-members', 'editor', false],
            'unknown ability' => ['unknown', 'viewer', false],
        ];
    }

    public static function accessCases(): array
    {
        return [
            'owner' => [1, 1, null, ['access_origin' => 'owned', 'access_role' => 'owner', 'can_edit' => true]],
            'owner invalid pivot' => [1, 1, 'admin', ['access_origin' => 'owned', 'access_role' => 'owner', 'can_edit' => true]],
            'editor' => [1, 2, 'editor', ['access_origin' => 'direct', 'access_role' => 'editor', 'can_edit' => true]],
            'viewer' => [1, 2, 'viewer', ['access_origin' => 'direct', 'access_role' => 'viewer', 'can_edit' => false]],
            'no membership' => [1, 2, null, null],
            'fake owner' => [1, 2, 'owner', null],
            'admin' => [1, 2, 'admin', null],
            'case variant' => [1, 2, 'EDITOR', null],
            'zero actor' => [1, 0, 'editor', null],
            'zero owner' => [0, 2, 'editor', null],
        ];
    }

    #[DataProvider('accessCases')]
    public function test_visible_access_only_describes_valid_membership(int $owner, int $actor, ?string $role, ?array $expected): void
    {
        $this->assertSame($expected, VaultMembership::visibleAccess($owner, $actor, $role));
    }

    #[DataProvider('membershipCases')]
    public function test_membership_permissions_deny_by_default(string $ability, string $role, bool $expected): void
    {
        $this->assertSame($expected, in_array($role, VaultMembership::rolesFor($ability), true));
    }
}
