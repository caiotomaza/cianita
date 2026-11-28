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

    #[DataProvider('membershipCases')]
    public function test_membership_permissions_deny_by_default(string $ability, string $role, bool $expected): void
    {
        $this->assertSame($expected, in_array($role, VaultMembership::rolesFor($ability), true));
    }
}
