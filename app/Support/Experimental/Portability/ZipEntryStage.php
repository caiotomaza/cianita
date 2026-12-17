<?php

namespace App\Support\Experimental\Portability;

/** Cópia de stream para arquivo privado exclusivo; nunca recebe caminho vindo do ZIP. */
final class ZipEntryStage
{
    /** @param resource $input Stream aberto pelo chamador. */
    public static function write($input, string $target, int $expectedSize, int $expectedCrc): ?array
    {
        if (! is_resource($input) || $expectedSize < 0) {
            return null;
        }
        $output = fopen($target, 'xb');
        if ($output === false) {
            return null;
        }
        $sha = hash_init('sha256');
        $crc = hash_init('crc32b');
        $size = 0;
        try {
            if (! chmod($target, 0600)) {
                return null;
            }
            while (! feof($input)) {
                $bytes = fread($input, 65536);
                if ($bytes === false || ($bytes === '' && ! feof($input))) {
                    return null;
                }
                if (strlen($bytes) > $expectedSize - $size || fwrite($output, $bytes) !== strlen($bytes)) {
                    return null;
                }
                $size += strlen($bytes);
                hash_update($sha, $bytes);
                hash_update($crc, $bytes);
            }
            if ($size !== $expectedSize || hash_final($crc) !== sprintf('%08x', $expectedCrc) || ! fflush($output)) {
                return null;
            }

            return ['size' => $size, 'sha256' => hash_final($sha)];
        } finally {
            fclose($output);
        }
    }
}
