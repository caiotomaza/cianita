<?php

namespace Tests\Unit;

use App\Support\Experimental\Portability\PortableVaultCandidate as Vault;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PortableVaultCandidateTest extends TestCase
{
    private static function file(string $path, string $bytes = '# Café'): array
    {
        return ['path' => $path, 'kind' => 'file', 'bytes' => $bytes];
    }

    public function test_manifest_preserves_source_paths_and_hashes(): void
    {
        $body = "---\r\ntags: [rede]\r\n---\r\n[[Outra]]  \r\n";
        $entries = [self::file('Redes/Café.md', $body), self::file('Outra.md', '')];
        $manifest = Vault::manifest($entries, 2, 1024);
        $this->assertNotNull($manifest);
        $this->assertSame(1, $manifest['format_version']);
        $this->assertSame('Redes/Café.md', $manifest['entries'][1]['path']);
        $this->assertSame(hash('sha256', $body), $manifest['entries'][1]['sha256']);
        $this->assertSame(strlen($body), $manifest['entries'][1]['size']);
        $this->assertSame('literal-source', $manifest['entries'][1]['references']);
        $this->assertNull(Vault::manifest($entries, 1, 1024));
        $this->assertNull(Vault::manifest($entries, 2, strlen($body) - 1));
        $this->assertSame($manifest, Vault::manifest(array_reverse($entries), 2, 1024));
    }

    public static function paths(): array
    {
        return array_map(fn (string $path): array => [$path], [
            '../a.md', '/a.md', 'C:/a.md', 'a\\b.md', 'a//b.md', 'a/./b.md',
            'a/../b.md', '.obsidian/plugins/x.md', 'a/.git/x.md', 'CON.md', 'a%2f.md',
            'a.md ', "a\0.md", 'cianita-MANIFEST.json', str_repeat('a/', 16).'b.md',
        ]);
    }

    #[DataProvider('paths')]
    public function test_rejects_unsafe_logical_paths(string $path): void
    {
        $this->assertNull(Vault::pathKey($path));
    }

    public function test_rejects_duplicate_case_unicode_and_ancestor_collisions(): void
    {
        foreach ([
            [self::file('A.md'), self::file('a.md')],
            [self::file('Café.md'), self::file("Cafe\u{0301}.md")],
            [self::file('P/a.md'), self::file('p/b.md')],
            [self::file('a.md'), self::file('a.md/b.md')],
            [self::file('a.md'), self::file('a.md')],
        ] as $entries) {
            $this->assertNull(Vault::manifest($entries, 8, 1024));
        }
        $this->assertNull(Vault::manifest([self::file('a.sh')], 8, 1024));
        $this->assertNull(Vault::manifest([self::file('a.png', 'synthetic')], 8, 1024));
        $this->assertNull(Vault::manifest([self::file('a.md', "\xFF")], 8, 1024));
    }

    public function test_preview_abort_or_explicit_skip_never_overwrites(): void
    {
        $incoming = [self::file('p/A.md'), self::file('new.md')];
        $existing = [self::file('p/a.md', 'Original')];
        $abort = Vault::preview($incoming, $existing, 'abort', 8, 1024);
        $this->assertSame(['p/A.md'], $abort['conflicts']);
        $this->assertSame([], $abort['selected']);
        $skip = Vault::preview($incoming, $existing, 'skip', 8, 1024);
        $this->assertSame(['new.md'], $skip['selected']);
        $this->assertSame('Original', $existing[0]['bytes']);
        $this->assertNull(Vault::preview($incoming, $existing, 'overwrite', 8, 1024));
        $this->assertSame(['p/A.md'], Vault::preview($incoming, [self::file('P/b.md')], 'skip', 8, 1024)['conflicts']);
    }
}
