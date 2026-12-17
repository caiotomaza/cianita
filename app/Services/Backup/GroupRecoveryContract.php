<?php

namespace App\Services\Backup;

use InvalidArgumentException;

final class GroupRecoveryContract
{
    public static function validate(array $core, array $users, array $vaults): void
    {
        $groups = self::index($core['groups'] ?? null);
        foreach ($groups as $group) {
            self::require(is_int($group['id']) && $group['id'] > 0 && is_bool($group['archived'] ?? null));
        }
        $spaces = [];
        foreach (self::rows($core['collective_spaces'] ?? null) as $space) {
            $id = $space['group_id'] ?? null;
            self::require(is_int($id) && isset($groups[$id]) && ! isset($spaces[$id]));
            $spaces[$id] = true;
        }
        self::require(count($spaces) === count($groups));
        $members = [];
        $owners = [];
        foreach (self::rows($core['group_memberships'] ?? null) as $member) {
            $gid = $member['group_id'] ?? null;
            $uid = $member['user_id'] ?? null;
            $role = $member['role'] ?? null;
            $active = $member['membership_active'] ?? null;
            self::require(is_int($gid) && is_int($uid) && isset($groups[$gid], $users[$uid])
                && ! isset($members[$gid][$uid]) && is_bool($active) && in_array($role, ['owner', 'manager', 'member'], true)
                && (! $active || $users[$uid]['is_active']) && ($role !== 'owner' || $active));
            $members[$gid][$uid] = $member;
            if ($role === 'owner') {
                self::require(! isset($owners[$gid]));
                $owners[$gid] = $uid;
            }
        }
        self::require(count($owners) === count($groups));
        foreach ($vaults as $vault) {
            self::require(array_key_exists('collective_space_id', $vault));
            $id = $vault['collective_space_id'];
            self::require($id === null || (is_int($id) && isset($spaces[$id])));
        }
        $invitations = self::index($core['group_invitations'] ?? null);
        $pending = [];
        foreach ($invitations as $invite) {
            $gid = $invite['group_id'] ?? null;
            $sender = $invite['sender_id'] ?? null;
            $recipient = $invite['recipient_id'] ?? null;
            $state = $invite['state'] ?? null;
            self::require(is_string($invite['id']) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $invite['id']) === 1
                && is_int($gid) && is_int($sender) && is_int($recipient) && $sender !== $recipient
                && isset($groups[$gid], $users[$sender], $users[$recipient])
                && in_array($state, ['pending', 'accepted', 'declined', 'expired', 'revoked'], true)
                && is_bool($invite['resolved'] ?? null) && $invite['resolved'] === ($state !== 'pending'));
            if ($state === 'pending') {
                self::require(! $groups[$gid]['archived'] && $owners[$gid] === $sender && $users[$recipient]['is_active']
                    && ! ($members[$gid][$recipient]['membership_active'] ?? false) && ! isset($pending[$gid][$recipient]));
                $pending[$gid][$recipient] = true;
            }
        }
        foreach (self::index($core['group_events'] ?? null) as $event) {
            $gid = $event['group_id'] ?? null;
            $actor = $event['actor_id'] ?? null;
            $target = $event['target_id'] ?? null;
            $invite = $event['invitation_id'] ?? null;
            self::require(is_int($event['id']) && $event['id'] > 0 && is_int($gid) && is_int($actor)
                && isset($groups[$gid], $users[$actor])
                && ($target === null || (is_int($target) && isset($users[$target])))
                && in_array($event['action'] ?? null, ['create', 'rename', 'archive', 'restore', 'invite', 'invite-accepted', 'invite-declined', 'invite-expired', 'invite-revoked', 'remove', 'leave', 'change-role', 'transfer', 'associate', 'account-deactivated', 'admin-inspect'], true));
            self::require($invite === null || (is_string($invite) && isset($invitations[$invite])
                && $invitations[$invite]['group_id'] === $gid && $invitations[$invite]['recipient_id'] === $target));
        }
    }

    private static function rows(mixed $rows): array
    {
        self::require(is_array($rows) && array_is_list($rows));
        foreach ($rows as $row) {
            self::require(is_array($row));
        }

        return $rows;
    }

    private static function index(mixed $rows): array
    {
        $result = [];
        foreach (self::rows($rows) as $row) {
            self::require((is_int($row['id'] ?? null) || is_string($row['id'] ?? null)) && ! isset($result[$row['id']]));
            $result[$row['id']] = $row;
        }

        return $result;
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new InvalidArgumentException('Contrato de grupos inválido.');
        }
    }
}
