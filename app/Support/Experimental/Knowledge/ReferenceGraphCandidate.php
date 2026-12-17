<?php

namespace App\Support\Experimental\Knowledge;

use App\Support\NoteReference;
use Normalizer;

/**
 * Índice efêmero de um snapshot já filtrado pelo servidor.
 * Não consulta nem implementa ACL, não prova completude, frescor ou hashes do storage.
 */
final class ReferenceGraphCandidate
{
    private array $paths = [];

    private array $names = [];

    private function __construct(private readonly array $notes, private readonly bool $complete = true)
    {
        foreach ($notes as $id => $note) {
            $this->paths[self::key($note['path'])][$id] = true;
            $this->names[self::key(basename($note['path']))][$id] = true;
            foreach ($note['aliases'] as $alias) {
                $this->names[self::key($alias.'.md')][$id] = true;
            }
        }
    }

    /**
     * visible: somente notas autorizadas e ativas (id, vault_id, version, path,
     * sha256, active, editable). derived: mapa por UUID com version, vault_id e
     * analysis de MarkdownMetadataCandidate. Nunca enumerar linhas invisíveis.
     */
    public static function fromSnapshot(int $vaultId, array $visible, array $derived, bool $allowUnanalyzed = false): ?self
    {
        if ($vaultId < 1 || ! array_is_list($visible)) {
            return null;
        }
        $notes = [];
        $complete = true;
        foreach ($visible as $row) {
            if (! is_array($row) || ($row['vault_id'] ?? null) !== $vaultId
                || ($row['active'] ?? null) !== true || ! is_bool($row['editable'] ?? null)
                || ! is_string($row['id'] ?? null) || NoteReference::canonicalUuid($row['id']) !== $row['id']
                || isset($notes[$row['id']]) || ! is_int($row['version'] ?? null) || $row['version'] < 1
                || ! is_string($row['path'] ?? null) || ! is_string($row['sha256'] ?? null)
                || preg_match('/\A[0-9a-f]{64}\z/', $row['sha256']) !== 1) {
                return null;
            }
            $path = self::path($row['path']);
            $record = $derived[$row['id']] ?? null;
            $analysis = is_array($record) ? ($record['analysis'] ?? null) : null;
            if ($path === null || ! is_array($record) || ($record['vault_id'] ?? null) !== $vaultId
                || ($record['version'] ?? null) !== $row['version']
                || ! array_key_exists('analysis', $record)
                || ($analysis === null ? ! $allowUnanalyzed : (! is_array($analysis)
                    || ($analysis['sha256'] ?? null) !== $row['sha256'] || ! self::validAnalysis($analysis)))) {
                // Não resolver ambiguidades com índice parcial/desatualizado.
                return null;
            }
            if ($analysis === null) {
                $complete = false;
                $analysis = ['aliases' => [], 'links' => []];
            }
            $notes[$row['id']] = [
                'path' => $path, 'version' => $row['version'], 'editable' => $row['editable'],
                'aliases' => $analysis['aliases'], 'links' => $analysis['links'], 'outline' => $analysis['outline'] ?? [],
            ];
        }
        ksort($notes, SORT_STRING);

        return new self($notes, $complete);
    }

    private static function validAnalysis(array $analysis): bool
    {
        if (! is_array($analysis['aliases'] ?? null) || ! array_is_list($analysis['aliases']) || count($analysis['aliases']) > 64
            || ! is_array($analysis['links'] ?? null) || ! array_is_list($analysis['links']) || count($analysis['links']) > 128) {
            return false;
        }
        foreach ($analysis['aliases'] as $alias) {
            if (! is_string($alias) || LogicalTree::segment($alias, 128) === null) {
                return false;
            }
        }
        foreach ($analysis['links'] as $link) {
            if (! is_array($link) || ! in_array($link['kind'] ?? null, ['wiki', 'relative'], true)
                || ! is_string($link['destination'] ?? null) || strlen($link['destination']) > 1024) {
                return false;
            }
        }

        if (array_key_exists('outline', $analysis)) {
            if (! is_array($analysis['outline']) || ! array_is_list($analysis['outline']) || count($analysis['outline']) > 128) {
                return false;
            }
            foreach ($analysis['outline'] as $index => $heading) {
                if (! is_array($heading) || ($heading['ordinal'] ?? null) !== $index
                    || ! is_int($heading['level'] ?? null) || $heading['level'] < 1 || $heading['level'] > 6
                    || ! is_string($heading['text'] ?? null) || strlen($heading['text']) > 256) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function path(string $value): ?string
    {
        if (strlen($value) > 1024 || str_contains($value, '#') || ! str_ends_with(strtolower($value), '.md')) {
            return null;
        }
        $parts = explode('/', $value);
        if (count($parts) > 16) {
            return null;
        }
        foreach ($parts as &$part) {
            $part = LogicalTree::segment($part, 128);
            if ($part === null) {
                return null;
            }
        }
        unset($part);
        $path = implode('/', $parts);

        return strlen($path) <= 1024 ? $path : null;
    }

    private static function key(string $value): string
    {
        return Normalizer::normalize(mb_convert_case($value, MB_CASE_FOLD, 'UTF-8'), Normalizer::FORM_C);
    }

    /** Apenas estados públicos ao snapshot: nunca retornar candidatos de ambiguidade. */
    public function resolve(string $sourceId, int $ordinal): array
    {
        $link = $this->notes[$sourceId]['links'][$ordinal] ?? null;
        if ($link === null) {
            return ['state' => 'unavailable'];
        }
        $destination = $link['destination'];
        $wiki = $link['kind'] === 'wiki';
        $heading = null;
        if ($wiki && str_contains($destination, '#')) {
            [$destination, $heading] = explode('#', $destination, 2);
            if ($heading === '' || strlen($heading) > 256 || str_starts_with($heading, '^') || str_contains($heading, '#')
                || preg_match('/[\p{C}]/u', $heading) !== 0) {
                return ['state' => 'blocked'];
            }
            if ($destination === '') {
                return $this->headingMatches($sourceId, $heading) ? ['state' => 'resolved', 'id' => $sourceId] : ['state' => 'blocked'];
            }
        }
        if ($wiki) {
            if (! str_ends_with(strtolower($destination), '.md')) {
                $destination .= '.md';
            }
        } else {
            if (str_starts_with($destination, './')) {
                $destination = substr($destination, 2);
            }
            $directory = dirname($this->notes[$sourceId]['path']);
            $destination = $directory === '.' ? $destination : $directory.'/'.$destination;
        }
        $path = self::path($destination);
        if ($path === null) {
            return ['state' => 'blocked'];
        }

        $bareWiki = $wiki && ! str_contains($path, '/');
        // Uma fonte não analisada pode conter aliases concorrentes.
        if ($bareWiki && ! $this->complete) {
            return ['state' => 'unavailable'];
        }
        $key = self::key($path);
        $matches = array_keys(($bareWiki ? $this->names : $this->paths)[$key] ?? []);

        return match (count($matches)) {
            0 => ['state' => 'missing'],
            1 => $heading === null || $this->headingMatches($matches[0], $heading) ? ['state' => 'resolved', 'id' => $matches[0]] : ['state' => 'blocked'],
            default => ['state' => 'ambiguous'],
        };
    }

    private function headingMatches(string $id, string $heading): bool
    {
        return count(array_filter($this->notes[$id]['outline'] ?? [], fn (array $item): bool => $item['text'] === $heading)) === 1;
    }

    public function backlinks(string $targetId): array
    {
        if (! isset($this->notes[$targetId])) {
            return [];
        }
        $sources = [];
        foreach ($this->notes as $id => $note) {
            foreach ($note['links'] as $ordinal => $link) {
                if (($this->resolve($id, $ordinal)['id'] ?? null) === $targetId) {
                    $sources[] = $id;

                    break;
                }
            }
        }

        return $sources;
    }

    /** Somente IDs/versionamento e arestas resolvidas no snapshot visível; sem graus ou totais globais. */
    public function graph(): ?array
    {
        $nodes = [];
        $edges = [];
        foreach ($this->notes as $id => $note) {
            $nodes[] = ['id' => $id, 'version' => $note['version']];
            foreach ($note['links'] as $ordinal => $link) {
                $target = $this->resolve($id, $ordinal)['id'] ?? null;
                if ($target !== null) {
                    $edges[$id.':'.$target] = ['from' => $id, 'to' => $target];
                }
            }
        }
        ksort($edges, SORT_STRING);

        return ['nodes' => $nodes, 'edges' => array_values($edges)];
    }

    /** Simulação de caminho com referências preservadas; não emite ordem de escrita. */
    public function previewRename(string $id, int $expectedVersion, string $newPath): ?array
    {
        $note = $this->notes[$id] ?? null;
        $path = self::path($newPath);
        if (! $this->complete || $note === null || ! $note['editable'] || $note['version'] !== $expectedVersion || $path === null
            || $path === $note['path']) {
            return null;
        }
        foreach ($this->notes as $otherId => $other) {
            if ($otherId !== $id && self::key($other['path']) === self::key($path)) {
                return null;
            }
        }
        $changed = $this->notes;
        $changed[$id]['path'] = $path;
        $after = new self($changed);
        $impacts = [];
        foreach ($this->notes as $sourceId => $source) {
            foreach ($source['links'] as $ordinal => $link) {
                $beforeState = $this->resolve($sourceId, $ordinal);
                $afterState = $after->resolve($sourceId, $ordinal);
                if ($beforeState !== $afterState) {
                    $impacts[] = ['source_id' => $sourceId, 'ordinal' => $ordinal, 'before' => $beforeState, 'after' => $afterState];
                }
            }
        }

        return [
            'id' => $id, 'expected_version' => $expectedVersion,
            'before_path' => $note['path'], 'after_path' => $path,
            'reference_policy' => 'preserve', 'impacts' => $impacts,
        ];
    }
}
