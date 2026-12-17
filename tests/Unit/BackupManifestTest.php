<?php

namespace Tests\Unit;

use App\Services\Backup\BackupManifest;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BackupManifestTest extends TestCase
{
    private const COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private static function entry(string $path, string $bytes): array
    {
        return ['path' => $path, 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes)];
    }

    private static function inventory(): array
    {
        return [
            self::entry('private/vaults/1/notes/legado.md', 'legado'),
            self::entry('database.dump', 'dump sintetico'),
            self::entry('private/vaults/1/notes/revisions/rev.md', 'revisao'),
            self::entry('private/desconhecido/objeto.bin', ''),
        ];
    }

    public function test_creates_deterministic_manifest_preserving_unknown_and_empty_objects(): void
    {
        $entries = self::inventory();
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);

        $this->assertSame(1, $manifest['format_version']);
        $this->assertSame('complete', $manifest['state']);
        $this->assertSame('database.dump', $manifest['entries'][0]['path']);
        $this->assertSame($manifest, BackupManifest::create(self::COMMIT, 17, array_reverse($entries)));
        $this->assertContains(self::entry('private/desconhecido/objeto.bin', ''), $manifest['entries']);

        BackupManifest::verify($manifest, array_reverse($entries), self::COMMIT, 17);
    }

    public function test_accepts_empty_private_inventory_with_nonempty_dump(): void
    {
        $entries = [self::entry('database.dump', 'dump sintetico')];
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);
        $this->assertSame($entries, $manifest['entries']);
        BackupManifest::verify($manifest, $entries, self::COMMIT, 17);
    }

    public static function unsafePaths(): array
    {
        return [
            'parent' => ['private/../secreto'],
            'absolute' => ['/private/nota.md'],
            'drive' => ['C:/private/nota.md'],
            'backslash' => ['private/a\\b'],
            'empty-segment' => ['private//nota.md'],
            'dot' => ['private/./nota.md'],
            'terminal-dot' => ['private/nota.'],
            'terminal-space' => ['private/nota '],
            'null-byte' => ["private/nota\0.md"],
            'invalid-utf8' => ["private/\xFF"],
            'newline' => ["private/nota\n.md"],
            'wrong-root' => ['config/.env'],
            'private-root' => ['private/'],
        ];
    }

    #[DataProvider('unsafePaths')]
    public function test_rejects_unsafe_path_without_echoing_it(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Entrada de inventario invalida.');
        BackupManifest::create(self::COMMIT, 17, [self::entry('database.dump', 'dump'), self::entry($path, 'nota')]);
    }

    public function test_rejects_duplicate_entry(): void
    {
        $entries = self::inventory();
        $entries[] = $entries[0];
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::create(self::COMMIT, 17, $entries);
    }

    public function test_rejects_file_directory_collision(): void
    {
        $entries = self::inventory();
        $entries[] = self::entry('private/vaults/1', 'arquivo');
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::create(self::COMMIT, 17, $entries);
    }

    public static function invalidEntries(): array
    {
        return [
            'missing-dump' => [[]],
            'empty-dump' => [[self::entry('database.dump', '')]],
            'negative-size' => [[['path' => 'database.dump', 'size' => -1, 'sha256' => str_repeat('a', 64)]]],
            'string-size' => [[['path' => 'database.dump', 'size' => '1', 'sha256' => str_repeat('a', 64)]]],
            'invalid-hash' => [[['path' => 'database.dump', 'size' => 1, 'sha256' => 'invalid']]],
            'unexpected-field' => [[self::entry('database.dump', 'dump') + ['secret' => 'sintetico']]],
            'missing-field' => [[['path' => 'database.dump', 'size' => 1]]],
            'not-list' => [['dump' => self::entry('database.dump', 'dump')]],
        ];
    }

    #[DataProvider('invalidEntries')]
    public function test_rejects_invalid_entry_or_missing_dump(array $entries): void
    {
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::create(self::COMMIT, 17, $entries);
    }

    public static function invalidMetadata(): array
    {
        return [
            'schema' => ['format_version', 2],
            'state' => ['state', 'partial'],
            'source' => ['source_commit', str_repeat('b', 40)],
            'postgres' => ['postgres_major', 16],
            'entries' => ['entries', 'invalid'],
        ];
    }

    #[DataProvider('invalidMetadata')]
    public function test_rejects_incomplete_or_incompatible_manifest(string $field, mixed $value): void
    {
        $manifest = BackupManifest::create(self::COMMIT, 17, self::inventory());
        $manifest[$field] = $value;
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::verify($manifest, self::inventory(), self::COMMIT, 17);
    }

    public function test_rejects_missing_observed_file(): void
    {
        $entries = self::inventory();
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);
        array_pop($entries);
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::verify($manifest, $entries, self::COMMIT, 17);
    }

    public function test_rejects_unexpected_observed_file(): void
    {
        $entries = self::inventory();
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);
        $entries[] = self::entry('private/extra.md', 'extra');
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::verify($manifest, $entries, self::COMMIT, 17);
    }

    public function test_rejects_hash_mismatch_even_with_same_size_and_redacts_path(): void
    {
        $entries = self::inventory();
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);
        $entries[0] = self::entry('private/vaults/1/notes/legado.md', 'mudado');
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Inventario divergente.');
        BackupManifest::verify($manifest, $entries, self::COMMIT, 17);
    }

    public function test_rejects_size_mismatch(): void
    {
        $entries = self::inventory();
        $manifest = BackupManifest::create(self::COMMIT, 17, $entries);
        $entries[0]['size']++;
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::verify($manifest, $entries, self::COMMIT, 17);
    }

    public function test_rejects_unexpected_manifest_field(): void
    {
        $manifest = BackupManifest::create(self::COMMIT, 17, self::inventory());
        $manifest['APP_KEY'] = 'sintetico';
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Campos do manifesto invalidos.');
        BackupManifest::verify($manifest, self::inventory(), self::COMMIT, 17);
    }

    public function test_rejects_invalid_source_revision(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::create('develop', 17, self::inventory());
    }

    public function test_rejects_unsupported_postgres_major(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BackupManifest::create(self::COMMIT, 16, self::inventory());
    }
}
