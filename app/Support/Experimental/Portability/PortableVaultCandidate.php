<?php

namespace App\Support\Experimental\Portability;

use App\Support\Experimental\Documents\UploadCandidate;
use App\Support\Experimental\Knowledge\LogicalTree;
use Normalizer;
use ZipArchive;

/** Laboratório de portabilidade: não extrai, autoriza, publica ou importa dados na instância. */
final class PortableVaultCandidate
{
    public const MANIFEST = 'cianita-manifest.json';

    /** Caminho lógico original preservado; chave apenas para colisões. */
    public static function pathKey(string $path): ?string
    {
        if (strlen($path) > 1024 || substr_count($path, '/') >= 16) {
            return null;
        }
        $keys = [];
        foreach (explode('/', $path) as $segment) {
            $name = LogicalTree::segment($segment, 255);
            if ($name === null || str_starts_with($name, '.')) {
                return null;
            }
            $key = Normalizer::normalize(mb_convert_case($name, MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_C);
            if ($key === false || $key === self::MANIFEST) {
                return null;
            }
            $keys[] = $key;
        }

        return implode('/', $keys);
    }

    /** Entrada: lista de path, kind (file/directory), bytes. Não aceita metadados privados. */
    public static function manifest(array $entries, int $maxEntries, int $maxBytes): ?array
    {
        if (! self::limits($maxEntries, $maxBytes) || ! array_is_list($entries) || count($entries) > $maxEntries) {
            return null;
        }
        $nodes = [];
        $explicit = [];
        $items = [];
        $total = 0;
        foreach ($entries as $entry) {
            if (! is_array($entry) || count($entry) !== 3 || ! is_string($entry['path'] ?? null)
                || ! is_string($entry['bytes'] ?? null) || ! in_array($entry['kind'] ?? null, ['file', 'directory'], true)) {
                return null;
            }
            $path = $entry['path'];
            $key = self::pathKey($path);
            $bytes = $entry['bytes'];
            $size = strlen($bytes);
            if ($key === null || isset($explicit[$key]) || $size > $maxBytes - $total) {
                return null;
            }
            $explicit[$key] = true;
            $total += $size;
            $parts = explode('/', $path);
            $folded = explode('/', $key);
            foreach ($parts as $i => $part) {
                $prefix = implode('/', array_slice($folded, 0, $i + 1));
                $node = [implode('/', array_slice($parts, 0, $i + 1)), $i === count($parts) - 1 ? $entry['kind'] : 'directory'];
                if (isset($nodes[$prefix]) && $nodes[$prefix] !== $node) {
                    return null;
                }
                $nodes[$prefix] = $node;
            }
            $mime = self::mime($entry['kind'], $path, $bytes, $maxBytes);
            if ($mime === null) {
                return null;
            }
            $items[] = [
                'path' => $path,
                'kind' => $entry['kind'],
                'mime' => $mime,
                'size' => $size,
                'sha256' => hash('sha256', $bytes),
                'references' => $mime === 'text/markdown' ? 'literal-source' : null,
            ];
        }
        usort($items, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return ['format_version' => 1, 'entries' => $items];
    }

    private static function mime(string $kind, string $path, string $bytes, int $maxBytes): ?string
    {
        if ($kind === 'directory') {
            return $bytes === '' ? 'inode/directory' : null;
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'md') {
            if (preg_match('//u', $bytes) !== 1 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $bytes) !== 0) {
                return null;
            }
            if ($bytes === '') {
                return 'text/markdown';
            }
        }
        $triage = UploadCandidate::screen(basename($path), $bytes, $maxBytes, 255, 4096, 16000000);
        if ($triage === null || ! in_array($triage['extension'], ['md', 'png', 'jpg', 'jpeg', 'webp'], true)) {
            return null;
        }

        return $triage['extension'] === 'md' ? 'text/markdown' : $triage['mime'];
    }

    /** Colisões com snapshot sintético; sem plano de escrita ou renomeação automática. */
    public static function preview(array $incoming, array $existing, string $resolution, int $maxEntries, int $maxBytes): ?array
    {
        $manifest = self::manifest($incoming, $maxEntries, $maxBytes);
        if ($manifest === null || self::manifest($existing, $maxEntries, $maxBytes) === null
            || ! in_array($resolution, ['abort', 'skip'], true)) {
            return null;
        }
        $conflicts = [];
        $selected = [];
        foreach ($incoming as $entry) {
            $key = self::pathKey($entry['path']);
            $collision = false;
            foreach ($existing as $other) {
                $otherKey = self::pathKey($other['path']);
                if ($key === $otherKey) {
                    $collision = $entry['kind'] !== 'directory' || $other['kind'] !== 'directory' || $entry['path'] !== $other['path'];
                } else {
                    $left = explode('/', $entry['path']);
                    $right = explode('/', $other['path']);
                    $leftKeys = explode('/', $key);
                    $rightKeys = explode('/', $otherKey);
                    for ($i = 0; $i < min(count($leftKeys), count($rightKeys)); $i++) {
                        if ($leftKeys[$i] !== $rightKeys[$i]) {
                            break;
                        }
                        if ($left[$i] !== $right[$i]) {
                            $collision = true;
                            break;
                        }
                    }
                    $collision = $collision
                        || ($entry['kind'] === 'file' && str_starts_with($otherKey, $key.'/'))
                        || ($other['kind'] === 'file' && str_starts_with($key, $otherKey.'/'));
                }
                if ($collision) {
                    break;
                }
            }
            if ($collision) {
                $conflicts[] = $entry['path'];
            } else {
                $selected[] = $entry['path'];
            }
        }

        return [
            'manifest' => $manifest,
            'conflicts' => $conflicts,
            'selected' => $conflicts !== [] && $resolution === 'abort' ? [] : $selected,
        ];
    }

    /** Cópia privada exclusiva e imutável fornecida pelo laboratório. Nunca extractTo(). */
    public static function inspect(string $path, int $maxArchive, int $maxExpanded, int $maxEntries, int $maxRatio): ?array
    {
        if (! self::limits($maxEntries, $maxExpanded) || $maxArchive < 1 || $maxArchive > 8 * 1024 * 1024
            || $maxRatio < 1 || $maxRatio > 1000 || is_link($path) || ! is_file($path)) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size < 4 || $size > $maxArchive || file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            return null;
        }
        $hash = hash_file('sha256', $path);
        $zip = new ZipArchive;
        if ($hash === false || $zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return null;
        }
        try {
            if ($zip->numFiles < 1 || $zip->numFiles > $maxEntries + 1) {
                return null;
            }
            $entries = [];
            $declared = null;
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || ! isset($stat['encryption_method'], $stat['comp_method'])
                    || $stat['encryption_method'] !== ZipArchive::EM_NONE
                    || ! in_array($stat['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)
                    || ! $zip->getExternalAttributesIndex($i, $os, $attributes)) {
                    return null;
                }
                $name = $stat['name'];
                $directory = str_ends_with($name, '/');
                $type = $os === ZipArchive::OPSYS_UNIX ? (($attributes >> 16) & 0170000) : 0;
                if (! in_array($type, $directory ? [0, 0040000] : [0, 0100000], true)
                    || ! in_array($os, [ZipArchive::OPSYS_UNIX, ZipArchive::OPSYS_DOS], true)
                    || ($os === ZipArchive::OPSYS_DOS && ((($attributes & 0x10) !== 0) !== $directory || ($attributes & 0x408) !== 0))) {
                    return null;
                }
                if ($stat['size'] < 0 || $stat['comp_size'] < 0 || $stat['comp_size'] > $size
                    || ($stat['size'] > 0 && $stat['comp_size'] === 0) || $stat['size'] > $maxExpanded - $total
                    || $stat['size'] > max(1, $stat['comp_size']) * $maxRatio
                    || ($directory && $stat['size'] !== 0)) {
                    return null;
                }
                $total += $stat['size'];
                $logical = $directory ? substr($name, 0, -1) : $name;
                if ($logical !== self::MANIFEST && self::pathKey($logical) === null) {
                    return null;
                }
                $bytes = $zip->getFromIndex($i, $stat['size'] + 1);
                if ($bytes === false || strlen($bytes) !== $stat['size'] || crc32($bytes) !== $stat['crc']) {
                    return null;
                }
                if ($logical === self::MANIFEST) {
                    if ($directory || $declared !== null || $bytes === '') {
                        return null;
                    }
                    $declared = $bytes;
                } else {
                    $entries[] = ['path' => $logical, 'kind' => $directory ? 'directory' : 'file', 'bytes' => $bytes];
                }
            }
            $manifest = self::manifest($entries, $maxEntries, $maxExpanded);
            if ($manifest === null || ($declared !== null && $declared !== self::encode($manifest)) || hash_file('sha256', $path) !== $hash) {
                return null;
            }

            return ['state' => 'candidate', 'entries' => $entries, 'manifest' => $manifest, 'archive_sha256' => $hash];
        } finally {
            $zip->close();
        }
    }

    /** Somente ZIP novo de fixture aberto pelo chamador; false invalida o artefato inteiro. */
    public static function populate(ZipArchive $zip, array $entries, int $maxEntries, int $maxBytes): bool
    {
        $manifest = self::manifest($entries, $maxEntries, $maxBytes);
        if ($manifest === null || $zip->numFiles !== 0) {
            return false;
        }
        $json = self::encode($manifest);
        $remaining = $maxBytes - strlen($json);
        foreach ($entries as $entry) {
            $remaining -= strlen($entry['bytes']);
            if ($remaining < 0) {
                return false;
            }
        }
        if ($remaining < 0) {
            return false;
        }
        foreach ($entries as $entry) {
            $ok = $entry['kind'] === 'directory'
                ? $zip->addEmptyDir($entry['path'], ZipArchive::FL_ENC_UTF_8)
                : $zip->addFromString($entry['path'], $entry['bytes'], ZipArchive::FL_ENC_UTF_8);
            if (! $ok) {
                return false;
            }
        }

        return $zip->addFromString(self::MANIFEST, $json, ZipArchive::FL_ENC_UTF_8);
    }

    private static function encode(array $manifest): string
    {
        return json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function limits(int $count, int $bytes): bool
    {
        return $count >= 1 && $count <= 256 && $bytes >= 1 && $bytes <= 16 * 1024 * 1024;
    }
}
