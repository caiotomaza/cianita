<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Ensaio Linux local, exclusivamente com arquivos sintéticos descartáveis.
 * Não usa storage da aplicação nem afirma sobrevivência a perda de energia.
 */
class JournalPublicationProbeTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/cianita-probe-'.bin2hex(random_bytes(16));
        $this->assertTrue(mkdir($this->directory, 0700));
    }

    protected function tearDown(): void
    {
        foreach (['pending', 'confirmed', 'second'] as $name) {
            $path = $this->directory.'/'.$name;
            if (is_file($path)) {
                unlink($path);
            }
        }

        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_synced_file_is_published_without_overwriting_existing_object(): void
    {
        $bytes = "\x00# Ação\r\n";
        $pending = $this->directory.'/pending';
        $confirmed = $this->directory.'/confirmed';
        $this->writeFile($pending, $bytes);

        // link, ao contrário de rename POSIX comum, falha se o destino existe.
        $this->assertTrue(link($pending, $confirmed));
        $this->syncDirectory();
        $this->assertSame(hash('sha256', $bytes), hash_file('sha256', $confirmed));
        $this->assertSame($bytes, file_get_contents($confirmed));
        $this->assertTrue(unlink($pending));
        $this->syncDirectory();

        $second = $this->directory.'/second';
        $this->writeFile($second, 'outro objeto');
        $this->assertFalse(@link($second, $confirmed));
        $this->assertSame($bytes, file_get_contents($confirmed));
        $this->assertSame('outro objeto', file_get_contents($second));
    }

    public function test_write_error_from_dev_full_is_not_acknowledged(): void
    {
        // Dispositivo Linux que devolve ENOSPC; não enche o disco do runner.
        $this->assertTrue(file_exists('/dev/full'));
        $stream = fopen('/dev/full', 'wb');
        $this->assertIsResource($stream);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Escrita ou sincronizacao falhou.');
            $this->writeAndSync($stream, 'sintetico');
        } finally {
            @fclose($stream);
        }
    }

    private function writeFile(string $path, string $bytes): void
    {
        $stream = fopen($path, 'xb');
        $this->assertIsResource($stream);

        try {
            $this->writeAndSync($stream, $bytes);
        } finally {
            fclose($stream);
        }
    }

    private function writeAndSync($stream, string $bytes): void
    {
        if (@fwrite($stream, $bytes) !== strlen($bytes) || ! @fflush($stream) || ! @fsync($stream)) {
            throw new RuntimeException('Escrita ou sincronizacao falhou.');
        }
    }

    private function syncDirectory(): void
    {
        $stream = fopen($this->directory, 'r');
        $this->assertIsResource($stream);

        try {
            $this->assertTrue(fsync($stream));
        } finally {
            fclose($stream);
        }
    }
}
