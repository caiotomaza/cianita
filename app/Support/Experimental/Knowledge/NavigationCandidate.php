<?php

namespace App\Support\Experimental\Knowledge;

use App\Support\NoteReference;

/** Snapshot efêmero já autorizado pelo servidor; não é Policy, persistência ou cache. */
final class NavigationCandidate
{
    public static function build(int $actor, int $vault, ?string $selected, array $visible, array $derived, int $favoriteOwner, int $favoriteVault, array $stored): ?array
    {
        if ($actor < 1 || $actor !== $favoriteOwner || $vault !== $favoriteVault || self::favoriteSet($stored) === null) {
            return null;
        }
        $graph = ReferenceGraphCandidate::fromSnapshot($vault, $visible, $derived)?->graph();
        if ($graph === null) {
            return null;
        }
        $labels = [];
        foreach ($visible as $row) {
            if (! self::label($row['title'] ?? null)) {
                return null;
            }
            $labels[$row['id']] = $row['title'];
        }
        if ($selected !== null && ! isset($labels[$selected])) {
            return null;
        }
        $outline = $selected === null ? [] : ($derived[$selected]['analysis']['outline'] ?? null);
        if (! is_array($outline) || ! array_is_list($outline) || count($outline) > 128) {
            return null;
        }
        $headings = [];
        foreach ($outline as $ordinal => $heading) {
            if (! is_array($heading) || ($heading['ordinal'] ?? null) !== $ordinal
                || ! is_int($heading['level'] ?? null) || $heading['level'] < 1 || $heading['level'] > 6
                || ! self::label($heading['text'] ?? null, true)) {
                return null;
            }
            $headings[] = ['ordinal' => $ordinal, 'level' => $heading['level'], 'text' => $heading['text']];
        }

        return [
            'vault_id' => $vault, 'selected' => $selected,
            'nodes' => array_map(fn (array $node): array => [...$node, 'title' => $labels[$node['id']]], $graph['nodes']),
            'edges' => $graph['edges'], 'outline' => $headings,
            'favorites' => array_values(array_filter($stored, fn (string $id): bool => isset($labels[$id]))),
        ];
    }

    /** Preferências do próprio ator/cofre, sem poda automática de entradas invisíveis. */
    public static function favorite(int $actor, int $vault, int $owner, int $storedVault, string $id, bool $enabled, array $visible, array $stored): ?array
    {
        $set = self::favoriteSet($stored);
        if ($actor < 1 || $actor !== $owner || $vault < 1 || $vault !== $storedVault || $set === null
            || ! array_is_list($visible) || count($visible) > 64 || NoteReference::canonicalUuid($id) !== $id) {
            return null;
        }
        $allowed = [];
        foreach ($visible as $row) {
            if (! is_array($row) || ($row['vault_id'] ?? null) !== $vault || ($row['active'] ?? null) !== true
                || ! is_string($row['id'] ?? null) || NoteReference::canonicalUuid($row['id']) !== $row['id']
                || isset($allowed[$row['id']])) {
                return null;
            }
            $allowed[$row['id']] = true;
        }
        if (! isset($allowed[$id])) {
            return null;
        }
        if ($enabled) {
            $set[$id] = true;
        } else {
            unset($set[$id]);
        }

        return count($set) <= 64 ? array_keys($set) : null;
    }

    private static function favoriteSet(array $stored): ?array
    {
        if (! array_is_list($stored) || count($stored) > 64) {
            return null;
        }
        $set = [];
        foreach ($stored as $id) {
            if (! is_string($id) || NoteReference::canonicalUuid($id) !== $id || isset($set[$id])) {
                return null;
            }
            $set[$id] = true;
        }

        return $set;
    }

    private static function label(mixed $value, bool $allowEmpty = false): bool
    {
        return is_string($value) && ($allowEmpty || trim($value) !== '') && strlen($value) <= 256
            && preg_match('/\A[^\p{C}\p{Zl}\p{Zp}]*\z/u', $value) === 1;
    }
}
