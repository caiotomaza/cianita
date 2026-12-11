<?php

namespace Tests\Unit;

use App\Services\Notes\JournalInspection;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class JournalInspectionTest extends TestCase
{
    private const NOTE = '12345678-1234-4234-8234-123456789abc';

    private const CURRENT = 'abcdefab-1234-4234-8234-123456789abc';

    private const NEXT = 'aaaaaaaa-1234-4234-8234-123456789abc';

    private static function fixture(): array
    {
        return [
            ['id' => self::NOTE, 'vault_id' => 7, 'version' => 3, 'revision_id' => self::CURRENT, 'archived' => false],
            ['id' => self::NEXT, 'note_id' => self::NOTE, 'vault_id' => 7, 'operation' => 'update', 'base_version' => 3, 'version' => 4, 'status' => 'prepared', 'sha256' => hash('sha256', "novo\r\n")],
            ['id' => self::CURRENT, 'note_id' => self::NOTE, 'vault_id' => 7, 'operation' => 'create', 'base_version' => 0, 'version' => 1, 'status' => 'committed', 'sha256' => hash('sha256', 'anterior')],
        ];
    }

    public function test_baseline_represents_observed_version_without_edit(): void
    {
        $note = ['id' => self::NOTE, 'vault_id' => 7, 'version' => 9, 'archived' => true, 'revision_id' => self::NEXT];
        $revision = ['id' => self::NEXT, 'note_id' => self::NOTE, 'vault_id' => 7, 'operation' => 'baseline',
            'base_version' => 9, 'version' => 9, 'status' => 'committed', 'sha256' => hash('sha256', 'legado')];
        $this->assertSame('current_verified', JournalInspection::inspect($note, $revision, $revision['sha256']));
        $this->assertSame('invalid_state', JournalInspection::inspect($note, array_replace($revision, ['status' => 'prepared']), $revision['sha256']));
        $this->assertSame('invalid_state', JournalInspection::inspect($note, array_replace($revision, ['base_version' => 8]), $revision['sha256']));
    }

    public function test_prepared_update_is_only_a_candidate_and_repeated_inspection_is_pure(): void
    {
        [$note, $revision, $current] = self::fixture();
        $original = [$note, $revision, $current];

        for ($i = 0; $i < 2; $i++) {
            $this->assertSame('prepared_candidate_only', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, $current['sha256']));
        }

        $this->assertSame($original, [$note, $revision, $current]);
    }

    public function test_prepared_creation_without_pointer(): void
    {
        [$note, $revision] = self::fixture();
        $note = array_replace($note, ['version' => 0, 'revision_id' => null]);
        $revision = array_replace($revision, ['operation' => 'create', 'base_version' => 0, 'version' => 1]);

        $this->assertSame('prepared_candidate_only', JournalInspection::inspect($note, $revision, $revision['sha256']));
        $this->assertSame('missing_or_unreadable', JournalInspection::inspect($note, $revision, null));
    }

    public function test_missing_or_corrupt_prepared_object_never_releases_writer(): void
    {
        [$note, $revision, $current] = self::fixture();

        $this->assertSame('missing_or_unreadable', JournalInspection::inspect($note, $revision, null, $current, $current['sha256']));
        $this->assertSame('content_unverified', JournalInspection::inspect($note, $revision, hash('sha256', "novo\n"), $current, $current['sha256']));
        $this->assertSame('content_unverified', JournalInspection::inspect($note, $revision, 'invalid', $current, $current['sha256']));
    }

    public static function invalidStates(): array
    {
        return [
            'stale-base' => ['note', 'version', 4],
            'archived' => ['note', 'archived', true],
            'prepared-pointer' => ['note', 'revision_id', self::NEXT],
            'bad-pointer' => ['note', 'revision_id', '../path'],
            'gap' => ['revision', 'version', 5],
            'unknown-operation' => ['revision', 'operation', 'migrate'],
            'unknown-status' => ['revision', 'status', 'discarded'],
            'overflow' => ['revision', 'base_version', 2147483647],
            'negative-base' => ['revision', 'base_version', -1],
            'bad-hash' => ['revision', 'sha256', 'bad'],
            'create-on-update' => ['revision', 'operation', 'create'],
        ];
    }

    #[DataProvider('invalidStates')]
    public function test_invalid_transition_is_rejected(string $entity, string $field, mixed $value): void
    {
        [$note, $revision, $current] = self::fixture();
        if ($entity === 'note') {
            $note[$field] = $value;
        } else {
            $revision[$field] = $value;
        }

        $this->assertSame('invalid_state', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, $current['sha256']));
    }

    public static function invalidScopes(): array
    {
        return [
            'other-vault' => ['vault_id', 8],
            'other-note' => ['note_id', self::CURRENT],
            'bad-id' => ['id', '../path'],
        ];
    }

    #[DataProvider('invalidScopes')]
    public function test_revision_scope_is_rejected(string $field, mixed $value): void
    {
        [$note, $revision, $current] = self::fixture();
        $revision[$field] = $value;

        $this->assertSame('invalid_scope', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, $current['sha256']));
    }

    public static function invalidCurrentReferences(): array
    {
        return [
            'other-vault' => ['vault_id', 8],
            'other-note' => ['note_id', self::NEXT],
            'wrong-id' => ['id', self::NEXT],
            'prepared' => ['status', 'prepared'],
            'future-version' => ['version', 4],
            'zero-version' => ['version', 0],
        ];
    }

    #[DataProvider('invalidCurrentReferences')]
    public function test_update_requires_valid_prior_reference(string $field, mixed $value): void
    {
        [$note, $revision, $current] = self::fixture();
        $current[$field] = $value;

        $this->assertSame('invalid_current_reference', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, $current['sha256']));
    }

    public function test_update_requires_verified_prior_bytes(): void
    {
        [$note, $revision, $current] = self::fixture();

        $this->assertSame('invalid_current_reference', JournalInspection::inspect($note, $revision, $revision['sha256']));
        $this->assertSame('invalid_current_reference', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, null));
        $this->assertSame('invalid_current_reference', JournalInspection::inspect($note, $revision, $revision['sha256'], $current, hash('sha256', 'alterado')));
    }

    public function test_committed_history_and_current_are_distinguished_without_republishing(): void
    {
        [$note, $revision, $current] = self::fixture();
        $note = array_replace($note, ['version' => 5, 'revision_id' => self::NEXT, 'archived' => true]);
        $revision['status'] = 'committed';

        $this->assertSame('historical_verified', JournalInspection::inspect($note, $current, $current['sha256']));
        $this->assertSame('current_verified', JournalInspection::inspect($note, $revision, $revision['sha256']));
        $this->assertSame('content_unverified', JournalInspection::inspect($note, $current, null));
        $this->assertSame('current_verified', JournalInspection::inspect($note, $revision, $revision['sha256']));
    }

    public function test_uuid_path_is_deterministic(): void
    {
        $this->assertSame('vaults/7/notes/'.self::NOTE.'/revisions/'.self::NEXT.'.md', JournalInspection::revisionPath(7, self::NOTE, self::NEXT));
    }

    public static function unsafePaths(): array
    {
        return [
            'zero-vault' => [0, self::NOTE, self::NEXT],
            'parent' => [7, '../private', self::NEXT],
            'absolute' => [7, self::NOTE, '/tmp/nota'],
            'backslash' => [7, self::NOTE, 'a\\b'],
            'null-byte' => [7, self::NOTE, self::NEXT."\0"],
        ];
    }

    #[DataProvider('unsafePaths')]
    public function test_invalid_uuid_path_is_rejected(int $vault, string $note, string $revision): void
    {
        $this->expectException(InvalidArgumentException::class);
        JournalInspection::revisionPath($vault, $note, $revision);
    }
}
