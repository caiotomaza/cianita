<?php

namespace Tests\Unit;

use App\Support\Experimental\Access\GroupGovernance;
use App\Support\VaultMembership;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GroupGovernanceTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'accept' => ['pending', 'accept', -1, 'accepted'],
            'decline' => ['pending', 'decline', -1, 'declined'],
            'revoke' => ['pending', 'revoke', -1, 'revoked'],
            'early expiry' => ['pending', 'expire', -1, null],
            'expiry boundary' => ['pending', 'expire', 0, 'expired'],
            'expiry after deadline' => ['pending', 'expire', 1, 'expired'],
            'accept at deadline' => ['pending', 'accept', 0, null],
            'accept after deadline' => ['pending', 'accept', 1, null],
            'decline expired' => ['pending', 'decline', 1, null],
            'revoke expired' => ['pending', 'revoke', 1, null],
            'accept replay' => ['accepted', 'accept', -1, null],
            'accepted cannot revoke' => ['accepted', 'revoke', -1, null],
            'declined terminal' => ['declined', 'accept', -1, null],
            'revoked terminal' => ['revoked', 'accept', -1, null],
            'expired terminal' => ['expired', 'accept', -1, null],
            'unknown state' => ['unknown', 'accept', -1, null],
            'unknown action' => ['pending', 'unknown', -1, null],
        ];
    }

    #[DataProvider('transitions')]
    public function test_invitation_state_transition(string $state, string $action, int $offset, ?string $expected): void
    {
        $expires = new DateTimeImmutable('2026-12-01T12:00:00Z');
        $now = $expires->modify(sprintf('%+d seconds', $offset));

        $this->assertSame($expected, GroupGovernance::nextInvitationState($state, $action, $expires, $now));
    }

    public static function responses(): array
    {
        return [
            'recipient' => [7, 7, 3, 3, true, true, 'accept', 'accepted'],
            'decline' => [7, 7, 3, 3, true, true, 'decline', 'declined'],
            'other group' => [7, 8, 3, 3, true, true, 'accept', null],
            'other recipient' => [7, 7, 2, 3, true, true, 'accept', null],
            'inactive account' => [7, 7, 3, 3, false, true, 'accept', null],
            'archived group' => [7, 7, 3, 3, true, false, 'accept', null],
            'zero actor' => [7, 7, 0, 0, true, true, 'accept', null],
            'zero group' => [0, 0, 3, 3, true, true, 'accept', null],
            'recipient cannot revoke' => [7, 7, 3, 3, true, true, 'revoke', null],
        ];
    }

    #[DataProvider('responses')]
    public function test_response_candidate_is_scoped(int $group, int $invitationGroup, int $actor, int $recipient, bool $accountActive, bool $groupActive, string $action, ?string $expected): void
    {
        $expires = new DateTimeImmutable('2026-12-01T12:00:00Z');
        $this->assertSame($expected, GroupGovernance::responseCandidate($group, $invitationGroup, $actor, $recipient, $accountActive, $groupActive, 'pending', $action, $expires, $expires->modify('-1 second')));
    }

    private static function members(): array
    {
        return [
            ['group_id' => 7, 'user_id' => 1, 'role' => 'owner', 'account_active' => true, 'membership_active' => true],
            ['group_id' => 7, 'user_id' => 2, 'role' => 'manager', 'account_active' => true, 'membership_active' => true],
            ['group_id' => 7, 'user_id' => 3, 'role' => 'member', 'account_active' => true, 'membership_active' => true],
        ];
    }

    public static function changes(): array
    {
        return [
            'last owner cannot leave' => [1, 1, 'leave', null, false],
            'manager can leave' => [2, 2, 'leave', null, true],
            'member can leave' => [3, 3, 'leave', null, true],
            'cannot leave for another' => [1, 2, 'leave', null, false],
            'owner removes member' => [1, 3, 'remove', null, true],
            'manager cannot remove' => [2, 3, 'remove', null, false],
            'member cannot remove' => [3, 2, 'remove', null, false],
            'transfer to member' => [1, 3, 'transfer', null, true],
            'transfer to manager' => [1, 2, 'transfer', null, true],
            'transfer to self' => [1, 1, 'transfer', null, false],
            'manager cannot transfer' => [2, 3, 'transfer', null, false],
            'owner cannot self demote' => [1, 1, 'change-role', 'member', false],
            'owner cannot be assigned directly' => [1, 3, 'change-role', 'owner', false],
            'member cannot escalate' => [3, 3, 'change-role', 'manager', false],
            'owner can delegate manager' => [1, 3, 'change-role', 'manager', true],
            'owner can revoke manager' => [1, 2, 'change-role', 'member', true],
            'same role' => [1, 2, 'change-role', 'manager', false],
            'unknown role' => [1, 3, 'change-role', 'admin', false],
            'missing target' => [1, 4, 'transfer', null, false],
            'missing actor' => [4, 3, 'remove', null, false],
            'unsupported action' => [1, 3, 'delete-group', null, false],
            'extraneous role' => [1, 3, 'transfer', 'manager', false],
        ];
    }

    #[DataProvider('changes')]
    public function test_membership_change_candidate(int $actor, int $target, string $action, ?string $role, bool $expected): void
    {
        $members = self::members();
        $this->assertSame($expected, GroupGovernance::membershipChangeCandidate(7, true, $members, $actor, $target, $action, $role));
        $this->assertSame(self::members(), $members);
    }

    public function test_last_active_owner_cannot_leave_when_other_owner_is_inactive(): void
    {
        $members = self::members();
        $members[1]['role'] = 'owner';
        $this->assertTrue(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 1, 'leave'));
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 2, 'remove'));
        $members[1]['account_active'] = false;
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 1, 'leave'));
        $members[1]['account_active'] = true;
        $members[1]['membership_active'] = false;
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 1, 'leave'));
    }

    public function test_inactive_or_archived_scope_denies_changes(): void
    {
        $members = self::members();
        $members[2]['account_active'] = false;
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 3, 'transfer'));
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, false, $members, 1, 2, 'transfer'));
        $members[0]['membership_active'] = false;
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 2, 'transfer'));
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 2, 2, 'leave'));
    }

    public function test_invitation_does_not_create_membership_and_revocation_denies_subsequent_snapshot(): void
    {
        $members = self::members();
        $expires = new DateTimeImmutable('2026-12-01T12:00:00Z');
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 4));
        $this->assertSame('accepted', GroupGovernance::responseCandidate(7, 7, 4, 4, true, true, 'pending', 'accept', $expires, $expires->modify('-1 second')));
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 4));
        $members[] = ['group_id' => 7, 'user_id' => 4, 'role' => 'member', 'account_active' => true, 'membership_active' => true];
        $this->assertTrue(GroupGovernance::hasActiveMembership(7, true, $members, 4));
        $members[3]['membership_active'] = false;
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 4));
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, false, $members, 1));
    }

    public function test_invalid_snapshot_denies_even_valid_actor(): void
    {
        $members = self::members();
        $members[2]['group_id'] = 8;
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 1));
        $this->assertFalse(GroupGovernance::membershipChangeCandidate(7, true, $members, 1, 2, 'transfer'));
        $members = self::members();
        $members[] = $members[0];
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 1));
        $members = self::members();
        $members[2]['account_active'] = 'true';
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 1));
        $members = self::members();
        $members[2]['role'] = 'editor';
        $this->assertFalse(GroupGovernance::hasActiveMembership(7, true, $members, 1));
    }

    public function test_group_roles_do_not_grant_vault_permissions(): void
    {
        foreach (['owner', 'manager', 'member'] as $role) {
            $this->assertNotContains($role, VaultMembership::rolesFor('view'));
            $this->assertNotContains($role, VaultMembership::rolesFor('update'));
        }
    }
}
