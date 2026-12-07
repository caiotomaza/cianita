<?php

namespace App\Support\Experimental\Documents;

use App\Support\Experimental\Knowledge\LogicalTree;

/**
 * Regras puras sobre inventário confiável de ZIP ainda não extraído.
 * Não abre ZIP/XML, não confia em manifesto do cliente e não aprova OOXML.
 */
final class OoxmlInventoryCandidate
{
    /**
     * Cada entrada regular: name, compressed, expanded, encrypted, symlink.
     * Diretórios explícitos e nomes fora do subconjunto ASCII são recusados.
     * Limites explícitos para quantidade, tamanho expandido, razão e profundidade.
     */
    public static function accepts(string $extension, array $entries, int $maxEntries, int $maxExpanded, int $maxRatio, int $maxDepth): bool
    {
        if (! in_array($extension, ['docx', 'xlsx'], true) || ! array_is_list($entries)
            || $maxEntries < 1 || $maxExpanded < 1 || $maxRatio < 1 || $maxDepth < 1
            || $entries === [] || count($entries) > $maxEntries) {
            return false;
        }
        $seen = [];
        $total = 0;
        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['name'] ?? null)
                || ! is_int($entry['compressed'] ?? null) || ! is_int($entry['expanded'] ?? null)
                || ($entry['encrypted'] ?? null) !== false || ($entry['symlink'] ?? null) !== false
                || ($entry['regular'] ?? null) !== true) {
                return false;
            }
            $name = $entry['name'];
            $compressed = $entry['compressed'];
            $expanded = $entry['expanded'];
            if (strlen($name) > 512 || $compressed < 0 || $expanded < 0 || $expanded > $maxExpanded - $total
                || ($expanded > 0 && $compressed === 0)
                || ($compressed > 0 && (intdiv($expanded, $compressed) > $maxRatio
                    || (intdiv($expanded, $compressed) === $maxRatio && $expanded % $compressed !== 0)))) {
                return false;
            }
            $parts = explode('/', $name);
            if (count($parts) > $maxDepth) {
                return false;
            }
            foreach ($parts as $part) {
                if (preg_match('/\A(?:[A-Za-z0-9_][A-Za-z0-9_.-]*|\[Content_Types\]\.xml|\.rels)\z/', $part) !== 1
                    || LogicalTree::segment($part, 128) === null) {
                    return false;
                }
            }

            $key = strtolower($name);
            if (isset($seen[$key]) || preg_match('~(?:^|/)(?:vbaproject[^/]*|activex|embeddings|externallinks|customui)(?:/|$)~i', $name) !== 0
                || preg_match('/\.(?:bin|exe|dll|com|bat|cmd|msi|scr|js|vbs|svg|zip|rar|7z|docm|xlsm|docx|xlsx|pdf)$/i', $name) !== 0
                || ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['xml', 'rels', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                return false;
            }
            $seen[$key] = $name;
            $total += $expanded;
        }

        // Conflito arquivo/diretório: a mesma chave não pode ser ancestral.
        foreach ($seen as $key => $name) {
            $parts = explode('/', $key);
            array_pop($parts);
            while ($parts !== []) {
                if (isset($seen[implode('/', $parts)])) {
                    return false;
                }
                array_pop($parts);
            }
        }
        $main = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
        $other = $extension === 'docx' ? 'xl/workbook.xml' : 'word/document.xml';

        return ($seen['[content_types].xml'] ?? null) === '[Content_Types].xml'
            && ($seen['_rels/.rels'] ?? null) === '_rels/.rels'
            && ($seen[$main] ?? null) === $main && ! isset($seen[$other]);
    }
}
