<?php

namespace Tests\Unit;

use App\Services\Notes\LegacyMigrationPlanner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LegacyMigrationPlannerTest extends TestCase
{
    private const NOTE = '12345678-1234-4234-8234-123456789abc';

    private const REVISION = 'abcdefab-1234-4234-8234-123456789abc';

    private static function note(): array
    {
        return ['id' => self::NOTE, 'vault_id' => 7, 'version' => 4, 'revision_id' => null, 'archived' => false];
    }

    private static function revision(): array
    {
        return [
            'id' => self::REVISION,
            'note_id' => self::NOTE,
            'vault_id' => 7,
            'version' => 2,
            'status' => 'committed',
            'sha256' => hash('sha256', 'sintetico'),
        ];
    }

    public static function corpus(): array
    {
        return [
            'empty' => ['', false, 1],
            'unicode-crlf' => ["# Ação\r\ncafé 🧪\r\n", false, 4],
            'archived' => ["nota\n", true, 9],
            'binary-bytes' => ["\x00\xFF\r\n", true, 2],
            'max-minus-one' => ['limite', false, 2147483646],
        ];
    }

    #[DataProvider('corpus')]
    public function test_candidate_preserves_logical_version_and_archive_state_without_mutation(string $bytes, bool $archived, int $version): void
    {
        $note = array_replace(self::note(), ['archived' => $archived, 'version' => $version]);
        $original = $note;
        $hash = hash('sha256', $bytes);
        $expected = [
            'note_id' => self::NOTE,
            'status' => 'candidate_only',
            'logical_version' => $version,
            'candidate_content_version' => $version,
            'archived' => $archived,
        ];

        $this->assertSame($expected, LegacyMigrationPlanner::inspect(7, $note, [], $hash, $hash));
        $this->assertSame($expected, LegacyMigrationPlanner::inspect(7, $note, [], $hash, $hash));
        $this->assertSame($original, $note);
    }

    public function test_rejects_other_vault_without_reporting_note_id(): void
    {
        $this->assertSame(['status' => 'scope_mismatch'], LegacyMigrationPlanner::inspect(8, self::note(), [], null, null));
    }

    public static function invalidNotes(): array
    {
        return [
            'invalid-id' => ['id', '../conteudo'],
            'zero-version' => ['version', 0],
            'negative-version' => ['version', -1],
            'string-version' => ['version', '4'],
            'overflow' => ['version', 2147483648],
            'unknown-archive-state' => ['archived', null],
        ];
    }

    #[DataProvider('invalidNotes')]
    public function test_rejects_invalid_metadata(string $field, mixed $value): void
    {
        $note = array_replace(self::note(), [$field => $value]);
        $this->assertSame('invalid_metadata', LegacyMigrationPlanner::inspect(7, $note, [], null, null)['status']);
    }

    public function test_rejects_exhausted_version(): void
    {
        $note = array_replace(self::note(), ['version' => 2147483647]);
        $this->assertSame('version_exhausted', LegacyMigrationPlanner::inspect(7, $note, [], null, null)['status']);
    }

    public function test_missing_pointer_field_is_not_legacy(): void
    {
        $note = self::note();
        unset($note['revision_id']);
        $this->assertSame('invalid_metadata', LegacyMigrationPlanner::inspect(7, $note, [], null, null)['status']);
    }

    public static function badHashes(): array
    {
        return [
            'missing-snapshot' => [null, hash('sha256', 'nota')],
            'missing-file' => [hash('sha256', 'nota'), null],
            'invalid-hash' => ['bad', 'bad'],
            'different-bytes' => [hash('sha256', "a\r\n"), hash('sha256', "a\n")],
        ];
    }

    #[DataProvider('badHashes')]
    public function test_rejects_unverified_legacy_content(?string $snapshot, ?string $observed): void
    {
        $this->assertSame('content_unverified', LegacyMigrationPlanner::inspect(7, self::note(), [], $snapshot, $observed)['status']);
    }

    public function test_pending_journal_blocks_legacy_candidate(): void
    {
        $revision = array_replace(self::revision(), ['status' => 'prepared']);
        $hash = hash('sha256', 'nota');
        $this->assertSame('journal_pending', LegacyMigrationPlanner::inspect(7, self::note(), [$revision], $hash, $hash)['status']);
    }

    public function test_committed_history_without_pointer_is_ambiguous(): void
    {
        $this->assertSame('ambiguous_history', LegacyMigrationPlanner::inspect(7, self::note(), [self::revision()], null, null)['status']);
    }

    public function test_valid_current_revision_is_not_a_legacy_candidate_even_after_archiving(): void
    {
        $note = array_replace(self::note(), ['revision_id' => self::REVISION, 'archived' => true]);
        $revision = self::revision();
        $expected = ['note_id' => self::NOTE, 'status' => 'already_versioned'];

        $this->assertSame($expected, LegacyMigrationPlanner::inspect(7, $note, [$revision], null, $revision['sha256']));
        $this->assertSame($expected, LegacyMigrationPlanner::inspect(7, $note, [$revision], null, $revision['sha256']));
    }

    public static function badRevisions(): array
    {
        return [
            'wrong-note' => ['note_id', 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa'],
            'wrong-vault' => ['vault_id', 8],
            'future-version' => ['version', 5],
            'zero-version' => ['version', 0],
            'unknown-status' => ['status', 'unknown'],
            'bad-hash' => ['sha256', 'invalid'],
            'bad-id' => ['id', '../nota'],
        ];
    }

    #[DataProvider('badRevisions')]
    public function test_rejects_invalid_reference(string $field, mixed $value): void
    {
        $note = array_replace(self::note(), ['revision_id' => self::REVISION]);
        $revision = array_replace(self::revision(), [$field => $value]);
        $this->assertSame('invalid_reference', LegacyMigrationPlanner::inspect(7, $note, [$revision], null, null)['status']);
    }

    public function test_rejects_missing_current_revision_and_duplicate_revision(): void
    {
        $note = array_replace(self::note(), ['revision_id' => self::REVISION]);
        $this->assertSame('invalid_reference', LegacyMigrationPlanner::inspect(7, $note, [], null, null)['status']);
        $revision = self::revision();
        $this->assertSame('invalid_reference', LegacyMigrationPlanner::inspect(7, $note, [$revision, $revision], null, $revision['sha256'])['status']);
    }

    public function test_existing_pointer_with_wrong_hash_is_not_accepted(): void
    {
        $note = array_replace(self::note(), ['revision_id' => self::REVISION]);
        $this->assertSame('content_unverified', LegacyMigrationPlanner::inspect(7, $note, [self::revision()], null, hash('sha256', 'alterado'))['status']);
    }

    public function test_summary_of_verified_inventory_is_redacted_and_excludes_zero_and_versioned(): void
    {
        $active = self::note();
        $archived = array_replace($active, ['id' => '00000000-0000-4000-8000-000000000021', 'archived' => true, 'version' => 2147483646]);
        $zero = array_replace($active, ['id' => '00000000-0000-4000-8000-000000000022', 'version' => 0]);
        $versioned = array_replace($active, ['id' => '00000000-0000-4000-8000-000000000023', 'revision_id' => self::REVISION]);
        $exhausted = array_replace($active, ['id' => '00000000-0000-4000-8000-000000000024', 'version' => 2147483647]);
        $ambiguous = array_replace($active, ['id' => '00000000-0000-4000-8000-000000000025']);
        $hash = hash('sha256', "# Ação\r\n");
        $entries = [];
        foreach ([$active, $archived, $exhausted, $ambiguous] as $note) {
            $entries[] = ['path' => 'private/vaults/7/notes/'.$note['id'].'.md', 'sha256' => $hash];
        }
        $core = [
            'notes' => [$active, $archived, $zero, $versioned, $exhausted, $ambiguous],
            'revisions' => [array_replace(self::revision(), ['note_id' => $ambiguous['id']])],
        ];
        $expected = [
            'active_candidates' => 1,
            'archived_candidates' => 1,
            'already_versioned' => 1,
            'version_zero_excluded' => 1,
            'blocked' => 2,
        ];

        $this->assertSame($expected, LegacyMigrationPlanner::summarizeVerified($core, $entries));
        $this->assertSame($expected, LegacyMigrationPlanner::summarizeVerified($core, $entries));
    }

    public function test_report_does_not_include_private_input_fields_or_hash(): void
    {
        $note = self::note() + ['title' => 'titulo privado', 'body' => 'corpo privado', 'path' => 'caminho privado'];
        $hash = hash('sha256', 'corpo privado');
        $report = LegacyMigrationPlanner::inspect(7, $note, [], $hash, $hash);

        $this->assertSame(['note_id', 'status', 'logical_version', 'candidate_content_version', 'archived'], array_keys($report));
        $this->assertNotContains($hash, $report);
        $this->assertNotContains('corpo privado', $report);
    }
}
