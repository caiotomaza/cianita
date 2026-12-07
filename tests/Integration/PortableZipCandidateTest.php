<?php

namespace Tests\Integration;

use App\Support\Experimental\Portability\PortableVaultCandidate as Vault;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class PortableZipCandidateTest extends TestCase
{
    private function fixture(array $entries, bool $symlink = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cianita-zip-');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::OVERWRITE));
        foreach ($entries as $name => $bytes) {
            $this->assertTrue($zip->addFromString($name, $bytes));
        }
        if ($symlink) {
            $this->assertTrue($zip->setExternalAttributesName('link.md', ZipArchive::OPSYS_UNIX, 0120777 << 16));
        }
        $this->assertTrue($zip->close());

        return $path;
    }

    private function inspect(string $path, int $count = 16, int $ratio = 100): ?array
    {
        try {
            $before = hash_file('sha256', $path);
            $result = Vault::inspect($path, 65536, 65536, $count, $ratio);
            $this->assertSame($before, hash_file('sha256', $path));

            return $result;
        } finally {
            unlink($path);
        }
    }

    public function test_actual_zip_rejects_hostile_entries_and_limits(): void
    {
        foreach ([
            ['../escape.md' => 'Nota'], ['/escape.md' => 'Nota'],
            ['.obsidian/plugins/a.md' => 'Nota'], ['a.md' => 'Nota', 'A.md' => 'Nota'],
            ['a.md' => 'Nota', 'a.md/b.md' => 'Nota'], ['a.sh' => 'Nota'],
            [Vault::MANIFEST => '{"format_version":2,"entries":[]}', 'a.md' => 'Nota'],
            [Vault::MANIFEST => '{"format_version":1,"entries":[]}', 'a.md' => 'Nota'],
        ] as $entries) {
            $this->assertNull($this->inspect($this->fixture($entries)));
        }
        $this->assertNull($this->inspect($this->fixture(['link.md' => '../outside.md'], true)));
        $this->assertNull($this->inspect($this->fixture(['a.md' => str_repeat('A', 5000)]), 16, 2));
        $this->assertNull($this->inspect($this->fixture(['a.md' => 'Nota', 'b.md' => 'Nota', 'c.md' => 'Nota']), 1));
    }

    public function test_manifest_duplicate_fields_and_noncanonical_bytes_are_rejected(): void
    {
        $entries = [['path' => 'a.md', 'kind' => 'file', 'bytes' => 'Nota']];
        $manifest = json_encode(Vault::manifest($entries, 16, 65536), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->assertNotNull($this->inspect($this->fixture(['a.md' => 'Nota', Vault::MANIFEST => $manifest])));
        $duplicate = str_replace('"format_version":1', '"format_version":2,"format_version":1', $manifest);
        $this->assertNull($this->inspect($this->fixture(['a.md' => 'Nota', Vault::MANIFEST => $duplicate])));
        $this->assertNull($this->inspect($this->fixture(['a.md' => 'Nota', Vault::MANIFEST => ' '.$manifest])));
        $this->assertNull($this->inspect($this->fixture(['a.md' => 'Outra', Vault::MANIFEST => $manifest])));
    }

    public function test_real_zip_without_manifest_is_only_a_candidate(): void
    {
        $result = $this->inspect($this->fixture(['Redes/Café.md' => "# Café\r\n[[Outra]]\r\n", 'Outra.md' => '']));
        $this->assertNotNull($result);
        $this->assertSame('candidate', $result['state']);
        $this->assertSame("# Café\r\n[[Outra]]\r\n", $result['entries'][0]['bytes']);
    }
}
