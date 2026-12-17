<?php

namespace App\Services\Notes;

use App\Support\Experimental\Portability\PortableVaultCandidate;

/** Validação integral antes de criar um cofre privado. Não extrai caminhos no filesystem. */
final class LocalVaultImport
{
    public static function plan(string $name, array $entries, bool $unwrap = false, int $maxEntries = PHP_INT_MAX, int $maxBytes = PHP_INT_MAX, bool $mixed = false, array $staged = []): ?array
    {
        if ($entries === [] || PortableVaultCandidate::manifest($entries, $maxEntries, $maxBytes, true) === null) {
            return null;
        }
        foreach ($entries as &$entry) {
            if (isset($staged[$entry['path']])) $entry['staged'] = $staged[$entry['path']];
        }
        unset($entry);
        if ($unwrap && $entries !== []) {
            $root = explode('/', $entries[0]['path'])[0];
            $all = true;
            $explicit = false;
            foreach ($entries as $entry) {
                $explicit = $explicit || ($entry['path'] === $root && $entry['kind'] === 'directory');
                $all = $all && ($entry['path'] === $root && $entry['kind'] === 'directory' || str_starts_with($entry['path'], $root.'/'));
            }
            if ($all && $explicit) {
                $name = $root;
                $entries = array_values(array_filter($entries, fn ($entry) => $entry['path'] !== $root));
                foreach ($entries as &$entry) {
                    $entry['path'] = substr($entry['path'], strlen($root) + 1);
                }
                unset($entry);
            }
        }
        if (FolderNames::normalize($name) !== $name || mb_strlen($name) > 120) {
            return null;
        }
        $folders = [];
        $notes = [];
        foreach ($entries as $entry) {
            $parts = explode('/', $entry['path']);
            $file = $entry['kind'] === 'file' ? array_pop($parts) : null;
            $path = '';
            foreach ($parts as $part) {
                if (FolderNames::normalize($part) !== $part) {
                    return null;
                }
                $path = $path === '' ? $part : $path.'/'.$part;
                $folders[$path] = $path;
                if (count($folders) > FolderNames::MAX_NODES) {
                    return null;
                }
            }
            if ($file !== null) {
                $markdown = str_ends_with(strtolower($file), '.md');
                if (! $markdown && ! $mixed) {
                    return null;
                }
                $title = $markdown ? substr($file, 0, -3) : $file;
                if (FolderNames::normalize($title) !== $title || mb_strlen($title) > 180 || str_ends_with(strtolower($title), '.md')) {
                    return null;
                }
                $notes[] = ['parent' => $path, 'title' => $title, 'body' => $entry['bytes']] + ($mixed ? ['filename' => $file, 'markdown' => $markdown] : []) + (isset($entry['staged']) ? ['staged' => $entry['staged']] : []);
            }
        }
        if (count($folders) + count($notes) > $maxEntries) {
            return null;
        }
        $folders = array_values($folders);
        usort($folders, fn ($a, $b) => substr_count($a, '/') <=> substr_count($b, '/') ?: strcmp($a, $b));

        return ['name' => $name, 'folders' => $folders, 'notes' => $notes];
    }
}
