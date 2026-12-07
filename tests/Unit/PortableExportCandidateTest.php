<?php

namespace Tests\Unit;

use App\Support\Experimental\Portability\PortableExportCandidate as Export;
use PHPUnit\Framework\TestCase;

class PortableExportCandidateTest extends TestCase
{
    public function test_role_and_explicit_delegation(): void
    {
        $this->assertTrue(Export::allows('owner', true, false, true));
        $this->assertTrue(Export::allows('admin', true, true, true));
        foreach (['editor', 'viewer', 'instance-admin', 'unknown'] as $role) {
            $this->assertFalse(Export::allows($role, true, true, true));
        }
        $this->assertFalse(Export::allows('admin', true, false, true));
        $this->assertFalse(Export::allows('owner', false, true, true));
        $this->assertFalse(Export::allows('owner', true, true, false));
    }

    private static function row(int $vault, string $path, string $bytes = 'Nota'): array
    {
        return ['vault_id' => $vault, 'path' => $path, 'kind' => 'file', 'bytes' => $bytes, 'version' => 1,
            'sha256' => hash('sha256', $bytes), 'committed' => true, 'authorized' => true];
    }

    public function test_scope_filters_siblings_other_vault_and_ancestors(): void
    {
        $rows = [self::row(1, 'Privado/Partilha/a.md'), self::row(1, 'Privado/Partilha2/b.md'),
            self::row(1, 'Privado/c.md'), self::row(2, 'Privado/Partilha/d.md')];
        $projection = Export::project(1, 'Privado/Partilha', $rows, 8, 1024);
        $this->assertSame([['path' => 'a.md', 'kind' => 'file', 'bytes' => 'Nota']], $projection['entries']);
        $this->assertSame($projection, Export::project(1, 'Privado/Partilha', array_reverse($rows), 8, 1024));
        $rows[0]['version'] = 2;
        $this->assertNotSame($projection['snapshot'], Export::project(1, 'Privado/Partilha', $rows, 8, 1024)['snapshot']);
        $rows[0]['authorized'] = false;
        $this->assertNull(Export::project(1, 'Privado/Partilha', $rows, 8, 1024));
        $rows[0]['authorized'] = true;
        $rows[0]['sha256'] = str_repeat('a', 64);
        $this->assertNull(Export::project(1, 'Privado/Partilha', $rows, 8, 1024));
    }

    public function test_snapshot_binds_kind_and_is_order_independent(): void
    {
        $file = self::row(1, 'Pasta/a.md', '');
        $other = self::row(1, 'Pasta/b.md');
        $projection = Export::project(1, 'Pasta', [$file, $other], 8, 1024);
        $this->assertNotNull($projection);
        $this->assertSame($projection, Export::project(1, 'Pasta', [$other, $file], 8, 1024));
        $file['kind'] = 'directory';
        $this->assertNotSame($projection['snapshot'], Export::project(1, 'Pasta', [$file, $other], 8, 1024)['snapshot']);
    }

    public function test_expiry_scope_hash_and_revocation_before_and_after_publication(): void
    {
        $snapshot = str_repeat('a', 64);
        $archive = str_repeat('b', 64);
        $ticket = Export::pending(1, 2, 'Pasta', 3, $snapshot, 100, 200, true);
        $this->assertNotNull($ticket);
        $this->assertNull(Export::pending(1, 2, 'Pasta', 3, $snapshot, 100, 100, true));
        $this->assertFalse(Export::readable($ticket, 1, 2, 'Pasta', 3, 101, true, $archive));
        $this->assertNull(Export::publish($ticket, 1, 2, 'Pasta', 4, 101, true, $snapshot, $archive, true));
        $this->assertNull(Export::publish($ticket, 1, 2, 'Pasta', 3, 101, false, $snapshot, $archive, true));
        $this->assertNull(Export::publish($ticket, 1, 2, 'Pasta', 3, 101, true, $snapshot, $archive, false));
        $ready = Export::publish($ticket, 1, 2, 'Pasta', 3, 101, true, $snapshot, $archive, true);
        $this->assertNotNull($ready);
        $this->assertTrue(Export::readable($ready, 1, 2, 'Pasta', 3, 199, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 2, 'Pasta', 3, 200, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 2, 'Pasta', 4, 199, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 2, 'Pasta', 3, 199, false, $archive));
        $this->assertFalse(Export::readable($ready, 2, 2, 'Pasta', 3, 199, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 3, 'Pasta', 3, 199, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 2, null, 3, 199, true, $archive));
        $this->assertFalse(Export::readable($ready, 1, 2, 'Pasta', 3, 199, true, $snapshot));
        $this->assertNull(Export::publish($ready, 1, 2, 'Pasta', 3, 101, true, $snapshot, $archive, true));
    }
}
