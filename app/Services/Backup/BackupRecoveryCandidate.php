<?php

namespace App\Services\Backup;

use App\Services\Notes\JournalInspection;
use App\Support\VaultMembership;
use InvalidArgumentException;

/** Contrato de laboratório; não autoriza captura, restore ou expurgo de produção. */
final class BackupRecoveryCandidate
{
    public const MIGRATIONS = [
        '0001_01_01_000000_create_users_table',
        '0001_01_01_000001_create_cache_table',
        '0001_01_01_000002_create_jobs_table',
        '2026_11_15_000001_create_vaults_and_notes_tables',
        '2026_11_15_000002_create_note_revisions',
    ];

    public const JOURNAL_MIGRATIONS = [...self::MIGRATIONS, '2026_12_11_000001_harden_note_journal'];

    public const BASELINE_MIGRATIONS = [...self::JOURNAL_MIGRATIONS, '2026_12_11_000002_allow_legacy_baseline'];

    public const IDENTITY_MIGRATIONS = [...self::BASELINE_MIGRATIONS, '2026_12_11_000003_add_account_identity'];

    public const GROUP_MIGRATIONS = [...self::IDENTITY_MIGRATIONS, '2026_12_11_000004_create_collective_groups'];

    public const TREE_MIGRATIONS = [...self::GROUP_MIGRATIONS, '2026_12_11_000005_create_logical_folders'];

    public const ACL_MIGRATIONS = [...self::TREE_MIGRATIONS, '2026_12_11_000006_create_acl_grants'];

    public static function create(string $commit, int $postgresMajor, array $entries, array $core, string $logicalHash): array
    {
        $inventory = BackupManifest::create($commit, $postgresMajor, $entries);
        self::require(preg_match('/\A[0-9a-f]{64}\z/', $logicalHash) === 1);
        $migrations = $core['migrations'] ?? null;
        self::require(in_array($migrations, [self::MIGRATIONS, self::JOURNAL_MIGRATIONS, self::BASELINE_MIGRATIONS, self::IDENTITY_MIGRATIONS, self::GROUP_MIGRATIONS, self::TREE_MIGRATIONS, self::ACL_MIGRATIONS], true));
        $journal = $migrations !== self::MIGRATIONS;
        $acl = $migrations === self::ACL_MIGRATIONS;
        $tree = $acl || $migrations === self::TREE_MIGRATIONS;
        $groups = $tree || $migrations === self::GROUP_MIGRATIONS;
        $identity = $groups || $migrations === self::IDENTITY_MIGRATIONS;
        $baseline = $identity || $migrations === self::BASELINE_MIGRATIONS;
        $types = self::validateCore($inventory['entries'], $core, $journal, $baseline, $identity, $groups, $tree, $acl);

        return [
            'format_version' => $acl ? 8 : ($tree ? 7 : ($groups ? 6 : ($identity ? 5 : ($baseline ? 4 : ($journal ? 3 : 2))))),
            'state' => 'complete',
            'inventory' => $inventory,
            'logical_sha256' => $logicalHash,
            'migrations' => $migrations,
            'types' => $types,
        ];
    }

    public static function verify(array $manifest, string $commit, int $postgresMajor, array $entries, array $core, string $logicalHash): void
    {
        self::require($manifest === self::create($commit, $postgresMajor, $entries, $core, $logicalHash));
    }

    /** Valida o modelo efetivamente persistido, sem inferir grupos ou ACL futura. */
    private static function validateCore(array $entries, array $core, bool $journal, bool $baseline, bool $identity, bool $groups, bool $tree, bool $acl): array
    {
        self::require(count($core) === ($acl ? 14 : ($tree ? 13 : ($groups ? 12 : ($identity ? 7 : 6)))));
        $users = self::index($core['users'] ?? null);
        $vaults = self::index($core['vaults'] ?? null);
        $notes = self::index($core['notes'] ?? null);
        $revisions = self::index($core['revisions'] ?? null);
        $files = array_column($entries, null, 'path');
        $types = ['dump' => 1, 'legacy' => 0, 'revision' => 0, 'opaque' => count($files) - 1];
        foreach ($users as $user) {
            self::require(is_int($user['id']) && $user['id'] > 0);
        }
        if ($identity) {
            $spaces = $core['spaces'] ?? null;
            self::require(is_array($spaces) && array_is_list($spaces) && count($spaces) === count($users));
            $seenSpaces = [];
            foreach ($spaces as $space) {
                self::require(is_array($space) && is_int($space['user_id'] ?? null) && isset($users[$space['user_id']]) && ! isset($seenSpaces[$space['user_id']]));
                $seenSpaces[$space['user_id']] = true;
            }
            foreach ($users as $user) {
                self::require(is_bool($user['is_active'] ?? null) && is_bool($user['is_instance_admin'] ?? null)
                    && is_int($user['credential_epoch'] ?? null) && $user['credential_epoch'] >= 0);
            }
        }
        foreach ($vaults as $vault) {
            self::require(is_int($vault['id']) && $vault['id'] > 0 && is_int($vault['owner_id'] ?? null) && isset($users[$vault['owner_id']]));
            if ($identity) {
                self::require($users[$vault['owner_id']]['is_active']);
            }
        }
        if ($groups) {
            GroupRecoveryContract::validate($core, $users, $vaults);
        }
        if ($tree) {
            TreeRecoveryContract::validate($core['folders'] ?? null, $vaults, $notes);
        }
        if ($acl) {
            AclRecoveryContract::validate($core, $users, $vaults);
        }
        $members = $core['members'] ?? null;
        self::require(is_array($members) && array_is_list($members));
        $seen = [];
        foreach ($members as $member) {
            self::require(is_array($member) && is_int($member['vault_id'] ?? null) && is_int($member['user_id'] ?? null)
                && isset($vaults[$member['vault_id']], $users[$member['user_id']])
                && in_array($member['role'] ?? null, VaultMembership::rolesFor('view'), true));
            $key = $member['vault_id'].':'.$member['user_id'];
            self::require(! isset($seen[$key]));
            $seen[$key] = true;
        }
        $latest = [];
        $versions = [];
        $aborted = [];
        $requests = [];
        $baselines = [];
        foreach ($revisions as $revision) {
            $noteId = $revision['note_id'] ?? null;
            self::require(is_string($noteId) && isset($notes[$noteId]));
            $note = $notes[$noteId];
            $path = 'private/'.JournalInspection::revisionPath($revision['vault_id'], $noteId, $revision['id']);
            if ($journal) {
                self::require($revision['vault_id'] === $note['vault_id'] && array_key_exists('actor_id', $revision)
                    && array_key_exists('authorization_epoch', $revision) && array_key_exists('request_id', $revision)
                    && array_key_exists('abort_reason', $revision));
                $actor = $revision['actor_id'];
                $epoch = $revision['authorization_epoch'];
                $request = $revision['request_id'];
                self::require(($actor === null && $epoch === null && $request === null)
                    || (is_int($actor) && isset($users[$actor]) && is_int($epoch) && $epoch >= 0));
                if ($request !== null) {
                    self::require(is_string($request) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $request) === 1);
                    $requestKey = $revision['vault_id'].':'.$actor.':'.$request;
                    self::require(! isset($requests[$requestKey]));
                    $requests[$requestKey] = true;
                }
                if (($revision['status'] ?? null) === 'aborted') {
                    self::require(in_array($revision['abort_reason'], ['operator_discard', 'actor_revoked', 'missing_content', 'unknown_actor', 'divergent_content'], true)
                        && $note['revision_id'] !== $revision['id']
                        && is_int($revision['base_version']) && $revision['base_version'] >= 0
                        && $revision['version'] === $revision['base_version'] + 1
                        && (($revision['operation'] === 'create' && $revision['base_version'] === 0)
                            || ($revision['operation'] === 'update' && $revision['base_version'] >= 1))
                        && is_string($revision['sha256']) && preg_match('/\A[0-9a-f]{64}\z/', $revision['sha256']) === 1);
                    // Conteúdo abortado pode faltar ou divergir: preservar como opaco, nunca publicar.
                    $aborted[$noteId] = true;

                    continue;
                }
                self::require($revision['abort_reason'] === null);
            }
            if (($revision['operation'] ?? null) === 'baseline') {
                $legacy = 'private/vaults/'.$revision['vault_id'].'/notes/'.$noteId.'.md';
                self::require($baseline && $revision['status'] === 'committed'
                    && $revision['actor_id'] === null && $revision['authorization_epoch'] === null
                    && $revision['request_id'] === null && ! isset($baselines[$noteId])
                    && isset($files[$legacy]) && $files[$legacy]['sha256'] === $revision['sha256']);
                $baselines[$noteId] = $revision['version'];
            }
            self::require(isset($files[$path]) && ($revision['status'] ?? null) === 'committed');
            $hash = $files[$path]['sha256'];
            self::require(in_array(JournalInspection::inspect($note, $revision, $hash), ['current_verified', 'historical_verified'], true));
            $version = $revision['version'];
            self::require(! isset($versions[$noteId][$version]));
            $versions[$noteId][$version] = true;
            if (! isset($latest[$noteId]) || $version > $latest[$noteId]['version']) {
                $latest[$noteId] = $revision;
            }
            $types['revision']++;
            $types['opaque']--;
        }
        foreach ($baselines as $noteId => $version) {
            foreach (array_keys($versions[$noteId]) as $other) {
                self::require($other >= $version);
            }
        }
        foreach ($notes as $note) {
            $id = $note['id'];
            $vault = $note['vault_id'] ?? null;
            self::require(is_string($id) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $id) === 1
                && is_int($vault) && isset($vaults[$vault]) && is_int($note['version'] ?? null) && $note['version'] >= ($journal ? 0 : 1)
                && $note['version'] <= 2147483647 && is_bool($note['archived'] ?? null) && array_key_exists('revision_id', $note));
            if ($journal && $note['version'] === 0) {
                self::require($note['revision_id'] === null && ! $note['archived'] && ! isset($latest[$id]) && isset($aborted[$id]));

                continue;
            }
            if ($note['revision_id'] === null) {
                self::require(! isset($latest[$id]) && isset($files['private/vaults/'.$vault.'/notes/'.$id.'.md']));
                $types['legacy']++;
                $types['opaque']--;
            } else {
                self::require(isset($latest[$id]) && $latest[$id]['id'] === $note['revision_id']);
            }
        }

        return $types;
    }

    private static function index(mixed $rows): array
    {
        self::require(is_array($rows) && array_is_list($rows));
        $result = [];
        foreach ($rows as $row) {
            self::require(is_array($row) && (is_int($row['id'] ?? null) || is_string($row['id'] ?? null)) && ! isset($result[$row['id']]));
            $result[$row['id']] = $row;
        }

        return $result;
    }

    /** Candidato não destrutivo: nenhuma decisão implícita de retenção ou descarte. */
    public static function retentionEligible(bool $approved, int $keep, array $copies): array
    {
        self::require($keep >= 1 && array_is_list($copies));
        $verified = [];
        $seen = [];
        foreach ($copies as $copy) {
            self::require(is_array($copy) && is_string($copy['id'] ?? null) && preg_match('/\A[0-9a-f]{32}\z/', $copy['id']) === 1
                && is_int($copy['at'] ?? null) && $copy['at'] >= 0 && is_bool($copy['verified'] ?? null)
                && ! isset($seen[$copy['id']]));
            $seen[$copy['id']] = true;
            if ($copy['verified']) {
                $verified[] = $copy;
            }
        }
        if (! $approved) {
            return [];
        }
        usort($verified, static fn (array $a, array $b): int => ($b['at'] <=> $a['at']) ?: strcmp($a['id'], $b['id']));
        if (count($verified) <= $keep) {
            return [];
        }
        $cutoff = $verified[$keep - 1]['at'];

        return array_column(array_filter($verified, static fn (array $copy): bool => $copy['at'] < $cutoff), 'id');
    }

    /** Somente fonte primária validada pode originar reconstrução; nunca restaurar ACL de cache. */
    public static function derivedAction(bool $sourceVerified, bool $policyApproved, bool $authorized): string
    {
        return $sourceVerified && $policyApproved && $authorized ? 'rebuild' : 'blocked';
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new InvalidArgumentException('Snapshot de laboratorio incompleto, divergente ou incompativel.');
        }
    }
}
