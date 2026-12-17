<?php

namespace App\Support;

use FilesystemIterator;
use RuntimeException;

final class BootstrapState
{
    public static function validKey(mixed $key): bool
    {
        if (! is_string($key)) {
            return false;
        }

        if (str_starts_with($key, 'base64:')) {
            $encoded = substr($key, 7);
            $decoded = base64_decode($encoded, true);

            return $decoded !== false && strlen($decoded) === 32 && base64_encode($decoded) === $encoded;
        }

        return strlen($key) === 32;
    }

    public static function classify(bool $databaseOccupied, bool $storageOccupied, bool $redisOccupied): string
    {
        if ($databaseOccupied) {
            return 'existente';
        }

        return $storageOccupied || $redisOccupied ? 'inconsistente' : 'nova';
    }

    public static function storageOccupied(string $storage): bool
    {
        $base = realpath($storage);
        $app = $storage.DIRECTORY_SEPARATOR.'app';
        $private = $app.DIRECTORY_SEPARATOR.'private';

        if ($base === false || is_link($storage) || is_link($app) || is_link($private)
            || realpath($app) !== $base.DIRECTORY_SEPARATOR.'app'
            || realpath($private) !== $base.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private'
            || ! is_dir($private) || ! is_readable($private) || ! is_writable($private)
            || @disk_free_space($private) <= 0) {
            throw new RuntimeException('Storage privado indisponível.');
        }

        // Qualquer entrada, inclusive link/arquivo oculto, bloqueia instalação nova.
        if ((new FilesystemIterator($private, FilesystemIterator::SKIP_DOTS))->valid()) {
            return true;
        }

        $public = $app.DIRECTORY_SEPARATOR.'public';

        return is_link($public) || (file_exists($public)
            && (! is_dir($public) || (new FilesystemIterator($public, FilesystemIterator::SKIP_DOTS))->valid()));
    }
}
