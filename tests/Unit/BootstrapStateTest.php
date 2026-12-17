<?php

namespace Tests\Unit;

use App\Support\BootstrapState;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BootstrapStateTest extends TestCase
{
    public function test_key_format_accepts_only_correct_aes_256_length(): void
    {
        $key = str_repeat('a', 32);
        $this->assertTrue(BootstrapState::validKey($key));
        $this->assertTrue(BootstrapState::validKey('base64:'.base64_encode($key)));

        foreach ([null, false, 123, '', str_repeat('a', 31), str_repeat('a', 33),
            'base64:!', 'base64:'.base64_encode('short'),
            'base64:'.rtrim(base64_encode($key), '='),
            'base64:'.base64_encode($key)."\n"] as $invalid) {
            $this->assertFalse(BootstrapState::validKey($invalid));
        }
    }

    public function test_state_requires_all_three_empty_for_initial_installation(): void
    {
        $this->assertSame('nova', BootstrapState::classify(false, false, false));
        $this->assertSame('inconsistente', BootstrapState::classify(false, true, false));
        $this->assertSame('inconsistente', BootstrapState::classify(false, false, true));
        $this->assertSame('inconsistente', BootstrapState::classify(false, true, true));
        foreach ([false, true] as $storage) {
            foreach ([false, true] as $redis) {
                $this->assertSame('existente', BootstrapState::classify(true, $storage, $redis));
            }
        }
    }

    public function test_private_storage_is_inspected_without_modifying_entries(): void
    {
        $root = sys_get_temp_dir().'/cianita-bootstrap-'.bin2hex(random_bytes(12));
        $private = $root.'/app/private';
        $public = $root.'/app/public';
        mkdir($private, 0700, true);
        mkdir($public, 0700);

        try {
            $this->assertFalse(BootstrapState::storageOccupied($root));
            file_put_contents($private.'/fixture.md', 'synthetic');
            $this->assertTrue(BootstrapState::storageOccupied($root));
            $this->assertSame('synthetic', file_get_contents($private.'/fixture.md'));
            unlink($private.'/fixture.md');
            file_put_contents($public.'/fixture.txt', 'synthetic-public');
            $this->assertTrue(BootstrapState::storageOccupied($root));
            unlink($public.'/fixture.txt');
            symlink($public, $private.'/link');
            $this->assertTrue(BootstrapState::storageOccupied($root));
            unlink($private.'/link');
            rmdir($private);
            symlink($public, $private);
            $this->expectException(RuntimeException::class);
            BootstrapState::storageOccupied($root);
        } finally {
            foreach ([$private.'/fixture.md', $private.'/link', $public.'/fixture.txt'] as $file) {
                if (is_file($file) || is_link($file)) {
                    unlink($file);
                }
            }
            if (is_link($private)) {
                unlink($private);
            } elseif (is_dir($private)) {
                rmdir($private);
            }
            rmdir($public);
            rmdir($root.'/app');
            rmdir($root);
        }
    }
}
