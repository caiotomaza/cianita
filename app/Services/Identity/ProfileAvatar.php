<?php

namespace App\Services\Identity;

use InvalidArgumentException;
use RuntimeException;

/** Um PNG privado por conta, sem nomes fornecidos pelo cliente nem nova migration. */
final class ProfileAvatar
{
    public const MAX_BYTES = 524288;

    public static function validate(string $encoded): string
    {
        if (strlen($encoded) > 699052 || ($bytes = base64_decode($encoded, true)) === false || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Imagem inválida.');
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[2] !== IMAGETYPE_PNG || $info[0] < 1 || $info[1] < 1 || $info[0] > 256 || $info[1] > 256 || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new InvalidArgumentException('Use uma imagem PNG de até 256 × 256 pixels.');
        }
        // Valida estrutura e CRC; descarta formatos ativos e chunks de metadados.
        $offset = 8;
        $canonical = substr($bytes, 0, 8);
        $header = false;
        $data = '';
        $ended = false;
        while ($offset + 12 <= strlen($bytes)) {
            $size = unpack('N', substr($bytes, $offset, 4))[1];
            if ($size > self::MAX_BYTES || $offset + 12 + $size > strlen($bytes)) {
                throw new InvalidArgumentException('Imagem truncada.');
            }
            $chunk = substr($bytes, $offset + 4, $size + 4);
            $type = substr($chunk, 0, 4);
            if (! hash_equals(hash('crc32b', $chunk, true), substr($bytes, $offset + 8 + $size, 4)) || (! $header && $type !== 'IHDR')) {
                throw new InvalidArgumentException('Imagem corrompida.');
            }
            if ($type === 'IHDR') {
                if ($header || $size !== 13) {
                    throw new InvalidArgumentException('Cabeçalho inválido.');
                }
                // Canvas produz RGB/RGBA de 8 bits não entrelaçado. Mantemos contrato estreito.
                if (ord($chunk[12]) !== 8 || ! in_array(ord($chunk[13]), [2, 6], true) || substr($chunk, 14, 3) !== "\0\0\0") {
                    throw new InvalidArgumentException('Formato PNG não suportado.');
                }
                $header = true;
                $channels = ord($chunk[13]) === 6 ? 4 : 3;
            } elseif ($type === 'IDAT') {
                $data .= substr($chunk, 4);
            } elseif ($type === 'IEND') {
                if ($size !== 0 || $offset + 12 !== strlen($bytes) || $data === '') {
                    throw new InvalidArgumentException('Final de imagem inválido.');
                }
                $ended = true;
            } elseif (ctype_upper($type[0])) {
                // Não aceitar chunks críticos desconhecidos/paletas; somente PNG RGB/RGBA.
                throw new InvalidArgumentException('Formato PNG não suportado.');
            }
            if (in_array($type, ['IHDR', 'IDAT', 'IEND'], true)) {
                $canonical .= substr($bytes, $offset, $size + 12);
            }
            $offset += $size + 12;
            if ($ended) {
                break;
            }
        }
        if (! $ended || ! isset($channels)) {
            throw new InvalidArgumentException('Imagem incompleta.');
        }
        $stride = $info[0] * $channels + 1;
        $raw = @gzuncompress($data, $stride * $info[1]);
        if ($raw === false || strlen($raw) !== $stride * $info[1]) {
            throw new InvalidArgumentException('Dados PNG inválidos.');
        }
        for ($i = 0; $i < strlen($raw); $i += $stride) {
            if (ord($raw[$i]) > 4) {
                throw new InvalidArgumentException('Filtro PNG inválido.');
            }
        }
        return $canonical;
    }

    private static function directory(bool $create = false): string
    {
        $root = storage_path('app/private');
        $dir = $root.'/avatars';
        if (is_link($root) || realpath($root) !== realpath(storage_path('app')).DIRECTORY_SEPARATOR.'private' || is_link($dir)) {
            throw new RuntimeException('Armazenamento de avatar indisponível.');
        }
        if ($create && ! is_dir($dir) && ! @mkdir($dir, 0700) && ! is_dir($dir)) {
            throw new RuntimeException('Armazenamento de avatar indisponível.');
        }
        if (file_exists($dir) && (! is_dir($dir) || realpath($dir) !== $dir)) {
            throw new RuntimeException('Armazenamento de avatar inválido.');
        }
        return $dir;
    }

    private static function path(int $id, bool $create = false): string
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Conta inválida.');
        }
        return self::directory($create).'/'.$id.'.png';
    }

    public static function read(int $id): ?string
    {
        $path = self::path($id);
        if (! is_file($path) || is_link($path)) {
            return null;
        }
        $bytes = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        return is_string($bytes) && strlen($bytes) <= self::MAX_BYTES ? $bytes : null;
    }

    public static function exists(int $id): bool
    {
        try {
            $path = self::path($id);
            return is_file($path) && ! is_link($path);
        } catch (RuntimeException) {
            return false;
        }
    }

    public static function write(int $id, string $bytes): void
    {
        $path = self::path($id, true);
        if (is_link($path)) {
            throw new RuntimeException('Destino inválido.');
        }
        $tmp = dirname($path).'/.'.bin2hex(random_bytes(16)).'.tmp';
        $handle = fopen($tmp, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Falha ao gravar avatar.');
        }
        try {
            chmod($tmp, 0600);
            if (fwrite($handle, $bytes) !== strlen($bytes) || ! fflush($handle) || ! fsync($handle)) {
                throw new RuntimeException('Falha ao gravar avatar.');
            }
            fclose($handle);
            $handle = null;
            if (! rename($tmp, $path)) {
                throw new RuntimeException('Falha ao publicar avatar.');
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public static function remove(int $id): void
    {
        $path = self::path($id);
        if (is_link($path) || (file_exists($path) && ! unlink($path))) {
            throw new RuntimeException('Falha ao remover avatar.');
        }
    }
}
