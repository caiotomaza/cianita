<?php

namespace Tests\Unit;

use App\Services\Backup\BackupRecoveryCandidate as Recovery;
use App\Services\Notes\FolderNames;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class BackupRecoveryCandidateTest extends TestCase
{
    private const COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private const NOTE = '00000000-0000-0000-0000-000000000001';

    private const REV = '00000000-0000-0000-0000-000000000002';

    private static function entry(string $path, string $body): array
    {
        return ['path' => $path, 'size' => strlen($body), 'sha256' => hash('sha256', $body)];
    }

    private static function fixture(): array
    {
        return [
            [self::entry('database.dump', 'dump'), self::entry('private/vaults/1/notes/'.self::NOTE.'/revisions/'.self::REV.'.md', 'md'), self::entry('private/opaque/original.bin', 'bytes')],
            [
                'migrations' => Recovery::MIGRATIONS,
                'users' => [['id' => 1], ['id' => 2]],
                'vaults' => [['id' => 1, 'owner_id' => 1]],
                'members' => [['vault_id' => 1, 'user_id' => 2, 'role' => 'viewer']],
                'notes' => [['id' => self::NOTE, 'vault_id' => 1, 'version' => 2, 'archived' => true, 'revision_id' => self::REV]],
                'revisions' => [['id' => self::REV, 'note_id' => self::NOTE, 'vault_id' => 1, 'version' => 1, 'base_version' => 0, 'operation' => 'create', 'status' => 'committed', 'sha256' => hash('sha256', 'md')]],
            ],
        ];
    }

    public function test_identity_contract_requires_exact_spaces_and_active_vault_owner(): void
    {
        [$files, $core] = self::fixture();
        $core['migrations'] = Recovery::IDENTITY_MIGRATIONS;
        $core['users'] = [
            ['id' => 1, 'is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0],
            ['id' => 2, 'is_active' => false, 'is_instance_admin' => true, 'credential_epoch' => 7],
        ];
        $core['spaces'] = [['user_id' => 1], ['user_id' => 2]];
        $core['revisions'][0] += ['actor_id' => null, 'authorization_epoch' => null, 'request_id' => null, 'abort_reason' => null];
        $hash = hash('sha256', 'logical');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        $this->assertSame(5, $manifest['format_version']);
        Recovery::verify($manifest, self::COMMIT, 17, $files, $core, $hash);
        $invalid = $core;
        $invalid['spaces'][1]['user_id'] = 1;
        $inactiveOwner = $core;
        $inactiveOwner['users'][0]['is_active'] = false;
        foreach ([$invalid, $inactiveOwner] as $candidate) {
            try {
                Recovery::create(self::COMMIT, 17, $files, $candidate, $hash);
                $this->fail('Identidade divergente aceita.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_group_contract_rejects_inconsistent_space_owner_invitation_and_audit(): void
    {
        [$files, $core] = self::fixture();
        $core['migrations'] = Recovery::GROUP_MIGRATIONS;
        $core['users'] = [
            ['id' => 1, 'is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0],
            ['id' => 2, 'is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0],
        ];
        $core['spaces'] = [['user_id' => 1], ['user_id' => 2]];
        $core['vaults'][0]['collective_space_id'] = 3;
        $core['revisions'][0] += ['actor_id' => null, 'authorization_epoch' => null, 'request_id' => null, 'abort_reason' => null];
        $core['groups'] = [['id' => 3, 'archived' => false]];
        $core['collective_spaces'] = [['group_id' => 3]];
        $core['group_memberships'] = [['group_id' => 3, 'user_id' => 1, 'role' => 'owner', 'membership_active' => true]];
        $invitation = '00000000-0000-4000-8000-000000000004';
        $core['group_invitations'] = [['id' => $invitation, 'group_id' => 3, 'recipient_id' => 2, 'sender_id' => 1, 'state' => 'pending', 'resolved' => false]];
        $core['group_events'] = [['id' => 1, 'group_id' => 3, 'actor_id' => 1, 'target_id' => 2, 'invitation_id' => $invitation, 'action' => 'invite']];
        $hash = hash('sha256', 'logical');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        $this->assertSame(6, $manifest['format_version']);
        Recovery::verify($manifest, self::COMMIT, 17, $files, $core, $hash);
        // O bridge do laboratório roda em processo PHP separado, sem autoload do Composer.
        $input = ['commit' => self::COMMIT, 'postgres' => 17, 'entries' => $files, 'core' => $core, 'logical_sha256' => $hash];
        $bridge = new Process([PHP_BINARY, __DIR__.'/../probes/backup_contract.php']);
        $bridge->setInput(json_encode($input, JSON_THROW_ON_ERROR));
        $bridge->mustRun();
        $this->assertSame($manifest, json_decode($bridge->getOutput(), true, 512, JSON_THROW_ON_ERROR));
        $bridge->setInput(json_encode($input + ['manifest' => $manifest], JSON_THROW_ON_ERROR));
        $bridge->mustRun();
        $this->assertSame("OK\n", $bridge->getOutput());
        $invalid = [];
        foreach (['collective_spaces', 'group_memberships'] as $key) {
            $candidate = $core;
            $candidate[$key] = [];
            $invalid[] = $candidate;
        }
        $candidate = $core;
        $candidate['users'][0]['is_active'] = false;
        $invalid[] = $candidate;
        $candidate = $core;
        $candidate['group_memberships'][] = ['group_id' => 3, 'user_id' => 2, 'role' => 'owner', 'membership_active' => true];
        $invalid[] = $candidate;
        $candidate = $core;
        $candidate['group_invitations'][0]['resolved'] = true;
        $invalid[] = $candidate;
        $candidate = $core;
        $candidate['group_events'][0]['target_id'] = 1;
        $invalid[] = $candidate;
        $candidate = $core;
        $candidate['vaults'][0]['collective_space_id'] = 9;
        $invalid[] = $candidate;
        foreach ($invalid as $candidate) {
            try {
                Recovery::create(self::COMMIT, 17, $files, $candidate, $hash);
                $this->fail('Estado de grupo inválido aceito.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_tree_contract_and_standalone_bridge_reject_invalid_folder_edges(): void
    {
        [$files, $core] = self::fixture();
        $core['migrations'] = Recovery::TREE_MIGRATIONS;
        $core['users'] = [
            ['id' => 1, 'is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0],
            ['id' => 2, 'is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0],
        ];
        $core['spaces'] = [['user_id' => 1], ['user_id' => 2]];
        $core['vaults'][0] += ['collective_space_id' => null, 'tree_version' => 2];
        $core['notes'][0]['folder_id'] = 10;
        $core['revisions'][0] += ['actor_id' => null, 'authorization_epoch' => null, 'request_id' => null, 'abort_reason' => null];
        foreach (['groups', 'collective_spaces', 'group_memberships', 'group_invitations', 'group_events'] as $key) {
            $core[$key] = [];
        }
        $core['folders'] = [['id' => 10, 'vault_id' => 1, 'parent_id' => null, 'name' => 'Café',
            'name_key' => FolderNames::key('Café'), 'version' => 1, 'archived' => true]];
        $hash = hash('sha256', 'logical');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        $this->assertSame(7, $manifest['format_version']);
        $bridge = new Process([PHP_BINARY, __DIR__.'/../probes/backup_contract.php']);
        $bridge->setInput(json_encode(['commit' => self::COMMIT, 'postgres' => 17, 'entries' => $files, 'core' => $core, 'logical_sha256' => $hash, 'manifest' => $manifest], JSON_THROW_ON_ERROR));
        $bridge->mustRun();
        $this->assertSame("OK\n", $bridge->getOutput());
        $acl = $core;
        $acl['migrations'] = Recovery::ACL_MIGRATIONS;
        $acl['acl_grants'] = [['id' => 1, 'vault_id' => 1, 'folder_id' => 10, 'user_id' => 2, 'group_id' => null,
            'issuer_id' => 1, 'delegated_from_id' => null, 'role' => 'viewer', 'revoked' => true,
            'allow_import' => false, 'allow_export' => false, 'allow_share' => false]];
        $aclManifest = Recovery::create(self::COMMIT, 17, $files, $acl, $hash);
        $this->assertSame(8, $aclManifest['format_version']);
        $bridge->setInput(json_encode(['commit' => self::COMMIT, 'postgres' => 17, 'entries' => $files, 'core' => $acl, 'logical_sha256' => $hash, 'manifest' => $aclManifest], JSON_THROW_ON_ERROR));
        $bridge->mustRun();
        $this->assertSame("OK\n", $bridge->getOutput());
        foreach (['folder_id' => 99, 'user_id' => 99, 'allow_share' => true, 'issuer_id' => 2, 'delegated_from_id' => 1] as $key => $value) {
            $invalid = $acl;
            $invalid['acl_grants'][0][$key] = $value;
            try {
                Recovery::create(self::COMMIT, 17, $files, $invalid, $hash);
                $this->fail('Grant inconsistente aceito.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        foreach (['cycle', 'scope', 'key', 'archive', 'missing'] as $kind) {
            $invalid = $core;
            match ($kind) {
                'cycle' => $invalid['folders'][0]['parent_id'] = 10,
                'scope' => $invalid['folders'][0]['vault_id'] = 99,
                'key' => $invalid['folders'][0]['name_key'] = str_repeat('0', 64),
                'archive' => $invalid['notes'][0]['archived'] = false,
                'missing' => $invalid['notes'][0]['folder_id'] = 99,
            };
            try {
                Recovery::create(self::COMMIT, 17, $files, $invalid, $hash);
                $this->fail('Árvore inválida aceita.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_preserves_opaque_bytes_and_all_revisions_with_acl(): void
    {
        [$files, $core] = self::fixture();
        $hash = hash('sha256', 'logical');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        $this->assertSame(['dump' => 1, 'legacy' => 0, 'revision' => 1, 'opaque' => 1], $manifest['types']);
        Recovery::verify($manifest, self::COMMIT, 17, array_reverse($files), $core, $hash);
    }

    public function test_accepts_legacy_without_inventing_revision_history(): void
    {
        [$files, $core] = self::fixture();
        $core['notes'][0]['revision_id'] = null;
        $core['revisions'] = [];
        $files[] = self::entry('private/vaults/1/notes/'.self::NOTE.'.md', '');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, hash('sha256', 'logical'));
        $this->assertSame(['dump' => 1, 'legacy' => 1, 'revision' => 0, 'opaque' => 2], $manifest['types']);
    }

    public function test_rejects_missing_corrupt_or_cross_scope_objects_and_invalid_acl(): void
    {
        [$files, $core] = self::fixture();
        $hash = hash('sha256', 'logical');
        $cases = [];
        $cases[] = [[$files[0], $files[2]], $core];
        $wrong = $files;
        $wrong[1]['sha256'] = $hash;
        $cases[] = [$wrong, $core];
        foreach (['prepared', 'unknown'] as $status) {
            $wrongCore = $core;
            $wrongCore['revisions'][0]['status'] = $status;
            $cases[] = [$files, $wrongCore];
        }
        $wrongCore = $core;
        $wrongCore['notes'][0]['vault_id'] = 9;
        $cases[] = [$files, $wrongCore];
        $wrongCore = $core;
        $wrongCore['members'][0]['role'] = 'admin';
        $cases[] = [$files, $wrongCore];
        $wrongCore = $core;
        $wrongCore['members'][0]['user_id'] = 99;
        $cases[] = [$files, $wrongCore];
        $wrongCore = $core;
        $wrongCore['migrations'][] = 'unknown';
        $cases[] = [$files, $wrongCore];
        foreach ($cases as [$observed, $metadata]) {
            try {
                Recovery::create(self::COMMIT, 17, $observed, $metadata, $hash);
                $this->fail('Snapshot divergente aceito.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_incomplete_manifest_and_different_logical_state_are_rejected(): void
    {
        [$files, $core] = self::fixture();
        $hash = hash('sha256', 'logical');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        foreach ([array_replace($manifest, ['state' => 'partial']), array_replace($manifest, ['format_version' => 1]), array_replace($manifest, ['logical_sha256' => str_repeat('0', 64)])] as $wrong) {
            try {
                Recovery::verify($wrong, self::COMMIT, 17, $files, $core, $hash);
                $this->fail('Manifesto divergente aceito.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_retention_never_selects_unverified_or_last_valid_copy_or_tied_cutoff(): void
    {
        $a = str_repeat('a', 32);
        $b = str_repeat('b', 32);
        $c = str_repeat('c', 32);
        $d = str_repeat('d', 32);
        $copies = [['id' => $a, 'at' => 1, 'verified' => true], ['id' => $b, 'at' => 2, 'verified' => true], ['id' => $c, 'at' => 2, 'verified' => true], ['id' => $d, 'at' => 3, 'verified' => false]];
        $this->assertSame([], Recovery::retentionEligible(false, 1, $copies));
        $this->assertSame([$a], Recovery::retentionEligible(true, 1, $copies));
        $this->assertSame([], Recovery::retentionEligible(true, 1, [$copies[0], $copies[3]]));
        $this->expectException(InvalidArgumentException::class);
        Recovery::retentionEligible(true, 0, $copies);
    }

    public function test_rebuild_never_uses_unverified_source_or_implicit_policy(): void
    {
        $this->assertSame('rebuild', Recovery::derivedAction(true, true, true));
        $this->assertSame('blocked', Recovery::derivedAction(false, true, true));
        $this->assertSame('blocked', Recovery::derivedAction(true, false, true));
        $this->assertSame('blocked', Recovery::derivedAction(true, true, false));
    }

    public function test_baseline_backup_requires_preserved_original_and_unknown_author(): void
    {
        [$files, $core] = self::fixture();
        $core['migrations'] = Recovery::BASELINE_MIGRATIONS;
        $core['revisions'][0] = array_replace($core['revisions'][0], [
            'operation' => 'baseline', 'version' => 2, 'base_version' => 2,
            'actor_id' => null, 'authorization_epoch' => null, 'request_id' => null, 'abort_reason' => null,
        ]);
        $hash = hash('sha256', 'logical');
        $files[] = self::entry('private/vaults/1/notes/'.self::NOTE.'.md', 'md');
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, $hash);
        $this->assertSame(4, $manifest['format_version']);
        Recovery::verify($manifest, self::COMMIT, 17, $files, $core, $hash);
        $missing = $files;
        array_pop($missing);
        $corrupt = $files;
        $corrupt[3]['sha256'] = hash('sha256', 'divergente');
        $actor = $core;
        $actor['revisions'][0]['actor_id'] = 1;
        $actor['revisions'][0]['authorization_epoch'] = 0;
        foreach ([[$missing, $core], [$corrupt, $core], [$files, $actor]] as [$observed, $metadata]) {
            try {
                Recovery::create(self::COMMIT, 17, $observed, $metadata, $hash);
                $this->fail('Baseline sem original ou com autoria inventada aceita.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_new_schema_preserves_aborted_evidence_without_inventing_actor(): void
    {
        [$files, $core] = self::fixture();
        $core['migrations'] = Recovery::JOURNAL_MIGRATIONS;
        $core['revisions'][0] += ['actor_id' => null, 'authorization_epoch' => null, 'request_id' => null, 'abort_reason' => null];
        $core['revisions'][] = array_replace($core['revisions'][0], [
            'id' => '00000000-0000-4000-8000-000000000099',
            'operation' => 'update', 'base_version' => 2, 'version' => 3,
            'status' => 'aborted', 'abort_reason' => 'unknown_actor',
        ]);
        $manifest = Recovery::create(self::COMMIT, 17, $files, $core, hash('sha256', 'logical'));
        $this->assertSame(3, $manifest['format_version']);
        $this->assertSame(1, $manifest['types']['revision']);
        Recovery::verify($manifest, self::COMMIT, 17, $files, $core, hash('sha256', 'logical'));
        $core['revisions'][1]['status'] = 'prepared';
        $this->expectException(InvalidArgumentException::class);
        Recovery::create(self::COMMIT, 17, $files, $core, hash('sha256', 'logical'));
    }
}
