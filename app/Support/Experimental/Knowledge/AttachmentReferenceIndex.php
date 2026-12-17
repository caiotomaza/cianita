<?php

namespace App\Support\Experimental\Knowledge;

use App\Support\NoteReference;

/** Índice efêmero de originais ativos já autorizados; não acessa filesystem ou rede. */
final class AttachmentReferenceIndex
{
    private array $paths = [];
    private array $names = [];

    /** @param iterable<array{id:string,path:string}> $records */
    public function __construct(iterable $records, private readonly string $sourceDirectory = '')
    {
        foreach ($records as $record) {
            $path = $record['path'];
            $id = NoteReference::canonicalUuid($record['id']);
            if ($id === null || self::path($path, '') !== $path) {
                continue;
            }
            $this->paths[$path][$id] = true;
            $this->names[basename($path)][$id] = true;
        }
    }

    public static function isImage(string $path): bool
    {
        return preg_match('/\.(?:png|jpe?g|webp)\z/iD', $path) === 1;
    }

    public static function isDocument(string $path): bool
    {
        return preg_match('/\.(?:pdf|docx?|xlsx?|pptx?|png|jpe?g|webp)\z/iD', $path) === 1;
    }

    /** Somente caminho lógico; referências Markdown relativas podem subir até a raiz, nunca além. */
    private static function path(string $value, string $base, bool $relative = false): ?string
    {
        if ($value === '' || strlen($value) > 4096 || str_starts_with($value, '/')
            || preg_match('/[\p{C}<>:"\\\\|?*%#]/u', $value) !== 0) {
            return null;
        }
        $parts = $base === '' ? [] : explode('/', $base);
        foreach (explode('/', $value) as $part) {
            if ($relative && $part === '.') {
                continue;
            }
            if ($relative && $part === '..' && $parts !== []) {
                array_pop($parts);
                continue;
            }
            if ($part === '' || $part === '.' || $part === '..' || strlen($part) > 240 || trim($part) !== $part) {
                return null;
            }
            $parts[] = $part;
        }

        return $parts === [] ? null : implode('/', $parts);
    }

    /** Retorna UUID único; nunca escolher arbitrariamente entre nomes duplicados. */
    public function resolve(string $destination, string $kind): ?string
    {
        if (! in_array($kind, ['embed', 'markdown-image', 'document'], true)) {
            return null;
        }
        $relative = $kind === 'markdown-image';
        $value = $relative ? rawurldecode($destination) : $destination;
        if (! ($kind === 'document' ? self::isDocument($value) : self::isImage($value))) {
            return null;
        }
        $path = self::path($value, $relative ? $this->sourceDirectory : '', $relative);
        if ($path === null) {
            return null;
        }
        $matches = array_keys(! $relative && ! str_contains($path, '/') ? ($this->names[$path] ?? []) : ($this->paths[$path] ?? []));

        return count($matches) === 1 ? $matches[0] : null;
    }
}
