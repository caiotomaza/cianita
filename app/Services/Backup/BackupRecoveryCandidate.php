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

    public static function create(string $commit, int $postgresMajor, array $entries, array $core, string $logicalHash): array
    {
        $inventory = BackupManifest::create($commit, $postgresMajor, $entries);
        self::require(preg_match('/\A[0-9a-f]{64}\z/', $logicalHash) === 1);
        $types = self::validateCore($inventory['entries'], $core);

        return [
            'format_version' => 2,
            'state' => 'complete',
            'inventory' => $inventory,
            'logical_sha256' => $logicalHash,
            'migrations' => self::MIGRATIONS,
            'types' => $types,
        ];
    }

    public static function verify(array $manifest, string $commit, int $postgresMajor, array $entries, array $core, string $logicalHash): void
    {
        self::require($manifest === self::create($commit, $postgresMajor, $entries, $core, $logicalHash));
    }

    /** Valida o modelo efetivamente persistido, sem inferir grupos ou ACL futura. */
    private static function validateCore(array $entries, array $core): array
    {
        self::require(count($core) === 6 && ($core['migrations'] ?? null) === self::MIGRATIONS);
        $users = self::index($core['users'] ?? null);
        $vaults = self::index($core['vaults'] ?? null);
        $notes = self::index($core['notes'] ?? null);
        $revisions = self::index($core['revisions'] ?? null);
        $files = array_column($entries, null, 'path');
        $types = ['dump' => 1, 'legacy' => 0, 'revision' => 0, 'opaque' => count($files) - 1];
        foreach ($users as $user) {
            self::require(is_int($user['id']) && $user['id'] > 0);
        }
        foreach ($vaults as $vault) {
            self::require(is_int($vault['id']) && $vault['id'] > 0 && is_int($vault['owner_id'] ?? null) && isset($users[$vault['owner_id']]));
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
        foreach ($revisions as $revision) {
            $noteId = $revision['note_id'] ?? null;
            self::require(is_string($noteId) && isset($notes[$noteId]));
            $note = $notes[$noteId];
            $path = 'private/'.JournalInspection::revisionPath($revision['vault_id'], $noteId, $revision['id']);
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
        foreach ($notes as $note) {
            $id = $note['id'];
            $vault = $note['vault_id'] ?? null;
            self::require(is_string($id) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/', $id) === 1
                && is_int($vault) && isset($vaults[$vault]) && is_int($note['version'] ?? null) && $note['version'] > 0
                && $note['version'] <= 2147483647 && is_bool($note['archived'] ?? null) && array_key_exists('revision_id', $note));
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
