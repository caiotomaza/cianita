<?php

namespace App\Support\Experimental\Documents;

use DOMDocument;
use DOMElement;
use DOMText;
use finfo;
use ZipArchive;

/**
 * Subconjunto conservador de DOCX, sem extração em disco.
 * Recebe somente cópia privada, exclusiva e imutável da tentativa;
 * não é validação OOXML integral, scanner, autorização ou publicação.
 */
final class DocxPackageCandidate
{
    private const CT = 'http://schemas.openxmlformats.org/package/2006/content-types';

    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const WP = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';

    private const A = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private const PIC = 'http://schemas.openxmlformats.org/drawingml/2006/picture';

    private const MAIN = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml';

    /** Limites de laboratório, sem defaults operacionais. */
    public static function inspect(string $path, int $maxArchive, int $maxExpanded, int $maxEntries, int $maxRatio): ?array
    {
        if (! class_exists(ZipArchive::class) || ! class_exists(DOMDocument::class)
            || $maxArchive < 1 || $maxArchive > 8 * 1024 * 1024 || $maxExpanded < 1 || $maxExpanded > 16 * 1024 * 1024
            || $maxEntries < 1 || $maxEntries > 128 || $maxRatio < 1 || is_link($path) || ! is_file($path)) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size < 4 || $size > $maxArchive) {
            return null;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)
            || file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            return null;
        }
        $hash = hash_file('sha256', $path);
        $zip = new ZipArchive;
        if ($hash === false || $zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return null;
        }
        try {
            if ($zip->numFiles < 3 || $zip->numFiles > $maxEntries) {
                return null;
            }
            $inventory = [];
            $stats = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || ! isset($stat['encryption_method'], $stat['comp_method'])
                    || ! in_array($stat['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)
                    || ! $zip->getExternalAttributesIndex($i, $os, $attributes)) {
                    return null;
                }
                $type = $os === ZipArchive::OPSYS_UNIX ? (($attributes >> 16) & 0170000) : 0;
                $inventory[] = [
                    'name' => $stat['name'], 'compressed' => $stat['comp_size'], 'expanded' => $stat['size'],
                    'encrypted' => $stat['encryption_method'] !== ZipArchive::EM_NONE,
                    'symlink' => $type === 0120000,
                    'regular' => in_array($type, [0, 0100000], true) && ! str_ends_with($stat['name'], '/'),
                ];
                $stats[] = $stat;
            }
            if (! OoxmlInventoryCandidate::accepts('docx', $inventory, $maxEntries, $maxExpanded, $maxRatio, 3)) {
                return null;
            }
            $parts = [];
            foreach ($stats as $i => $stat) {
                $name = $stat['name'];
                if (! in_array($name, ['[Content_Types].xml', '_rels/.rels', 'word/document.xml', 'word/_rels/document.xml.rels'], true)
                    && preg_match('~\Aword/media/[a-zA-Z0-9_-]{1,64}\.(?:png|jpe?g)\z~', $name) !== 1) {
                    return null;
                }
                if ($stat['size'] < 1) {
                    return null;
                }
                // Limite antes da leitura e conferência dos bytes efetivamente obtidos.
                $data = $zip->getFromIndex($i, $stat['size'] + 1);
                if ($data === false || strlen($data) !== $stat['size'] || crc32($data) !== $stat['crc']) {
                    return null;
                }
                if (str_starts_with($name, 'word/media/')) {
                    if (UploadCandidate::screen(basename($name), $data, $maxExpanded, 128, 4096, 16000000) === null) {
                        return null;
                    }
                    $parts[$name] = null;
                } else {
                    $xml = self::parseXml($data);
                    if ($xml === null) {
                        return null;
                    }
                    $parts[$name] = $xml;
                }
            }
            if (! self::contentTypes($parts) || self::relationships($parts['_rels/.rels'], true, $parts) === null) {
                return null;
            }
            $links = isset($parts['word/_rels/document.xml.rels'])
                ? self::relationships($parts['word/_rels/document.xml.rels'], false, $parts)
                : [];
            if ($links === null || ! self::document($parts['word/document.xml'], $links)) {
                return null;
            }
            $media = array_values(array_filter(array_keys($parts), fn (string $name): bool => str_starts_with($name, 'word/media/')));
            if (array_diff($media, $links) !== [] || hash_file('sha256', $path) !== $hash) {
                return null;
            }

            return ['sha256' => $hash, 'size' => $size, 'media' => count($media), 'state' => 'candidate'];
        } finally {
            $zip->close();
        }
    }

    private static function parseXml(string $data): ?DOMElement
    {
        if (preg_match('//u', $data) !== 1 || str_contains($data, "\0") || strlen($data) > 2 * 1024 * 1024) {
            return null;
        }
        $data = preg_replace('/\A\xEF\xBB\xBF/', '', $data);
        $data = preg_replace('/\A<\?xml version="1\.0"(?: encoding="UTF-8")?(?: standalone="(?:yes|no)")?\?>/i', '', $data);
        // Sem DTD, entidades declaradas, CDATA, comentários ou outras PIs.
        if (trim($data) === '' || str_contains($data, '<!') || str_contains($data, '<?')) {
            return null;
        }
        $dom = new DOMDocument;
        if (! $dom->loadXML($data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $dom->doctype !== null) {
            return null;
        }

        return $dom->documentElement;
    }

    private static function attrs(DOMElement $element, array $allowed): bool
    {
        foreach ($element->attributes as $attr) {
            $key = ($attr->namespaceURI ?? '').'|'.$attr->localName;
            if (! in_array($key, $allowed, true) || strlen($attr->value) > 512) {
                return false;
            }
        }

        return true;
    }

    private static function leaf(DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if (! $child instanceof DOMText || trim($child->data) !== '') {
                return false;
            }
        }

        return true;
    }

    private static function contentTypes(array $parts): bool
    {
        $root = $parts['[Content_Types].xml'];
        if ($root->namespaceURI !== self::CT || $root->localName !== 'Types' || ! self::attrs($root, [])) {
            return false;
        }
        $types = [];
        $defaults = [
            'rels' => 'application/vnd.openxmlformats-package.relationships+xml',
            'xml' => 'application/xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        ];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMText && trim($child->data) === '') {
                continue;
            }
            if (! $child instanceof DOMElement || $child->namespaceURI !== self::CT || ! self::leaf($child)) {
                return false;
            }
            if ($child->localName === 'Default' && self::attrs($child, ['|Extension', '|ContentType'])) {
                $ext = $child->getAttribute('Extension');
                if (! isset($defaults[$ext]) || isset($types[$ext]) || $child->getAttribute('ContentType') !== $defaults[$ext]) {
                    return false;
                }
                $types[$ext] = true;
            } elseif ($child->localName === 'Override' && self::attrs($child, ['|PartName', '|ContentType'])
                && $child->getAttribute('PartName') === '/word/document.xml'
                && $child->getAttribute('ContentType') === self::MAIN && ! isset($types['main'])) {
                $types['main'] = true;
            } else {
                return false;
            }
        }
        if (! isset($types['main'], $types['rels'])) {
            return false;
        }
        foreach (array_keys($parts) as $name) {
            if (str_starts_with($name, 'word/media/') && ! isset($types[pathinfo($name, PATHINFO_EXTENSION)])) {
                return false;
            }
        }

        return true;
    }

    private static function relationships(DOMElement $root, bool $package, array $parts): ?array
    {
        if ($root->namespaceURI !== self::REL || $root->localName !== 'Relationships' || ! self::attrs($root, [])) {
            return null;
        }
        $links = [];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMText && trim($child->data) === '') {
                continue;
            }
            if (! $child instanceof DOMElement || $child->namespaceURI !== self::REL || $child->localName !== 'Relationship'
                || ! self::attrs($child, ['|Id', '|Type', '|Target']) || ! self::leaf($child)) {
                return null;
            }
            $id = $child->getAttribute('Id');
            $target = $child->getAttribute('Target');
            if (preg_match('/\ArId[1-9][0-9]{0,5}\z/', $id) !== 1 || isset($links[$id])) {
                return null;
            }
            if ($package) {
                if ($target !== 'word/document.xml' || $child->getAttribute('Type') !== self::R.'/officeDocument') {
                    return null;
                }
            } elseif (preg_match('~\Amedia/[a-zA-Z0-9_-]{1,64}\.(?:png|jpe?g)\z~', $target) !== 1
                || $child->getAttribute('Type') !== self::R.'/image' || ! array_key_exists('word/'.$target, $parts)) {
                return null;
            }
            $links[$id] = $package ? $target : 'word/'.$target;
        }

        return $package && count($links) !== 1 ? null : $links;
    }

    private static function document(DOMElement $root, array $links): bool
    {
        if ($root->namespaceURI !== self::W || $root->localName !== 'document') {
            return false;
        }
        // Allowlist deliberadamente estreita: sem campos (inclusive DDE), objetos,
        // altChunk, hyperlinks, estilos externos, AlternateContent ou XML arbitrário.
        $elements = [
            self::W => ['document', 'body', 'p', 'pPr', 'r', 'rPr', 't', 'b', 'i', 'sz', 'rFonts', 'br', 'tbl', 'tblPr', 'tblW',
                'tblGrid', 'gridCol', 'tr', 'tc', 'tcPr', 'tcW', 'sectPr', 'pgSz', 'pgMar', 'drawing'],
            self::WP => ['inline', 'extent', 'effectExtent', 'docPr', 'cNvGraphicFramePr'],
            self::A => ['graphic', 'graphicData', 'graphicFrameLocks', 'blip', 'stretch', 'fillRect', 'xfrm', 'off', 'ext', 'prstGeom', 'avLst'],
            self::PIC => ['pic', 'nvPicPr', 'cNvPr', 'cNvPicPr', 'blipFill', 'spPr'],
        ];
        $wordAttrs = array_map(fn (string $name): string => self::W.'|'.$name,
            ['val', 'ascii', 'hAnsi', 'w', 'h', 'type', 'top', 'right', 'bottom', 'left', 'header', 'footer', 'gutter']);
        $drawingAttrs = array_map(fn (string $name): string => '|'.$name,
            ['cx', 'cy', 'x', 'y', 'l', 't', 'r', 'b', 'id', 'name', 'descr', 'uri', 'prst', 'distT', 'distB', 'distL', 'distR', 'noChangeAspect']);
        $stack = [[$root, 1]];
        $count = 0;
        $used = [];
        while ($stack !== []) {
            [$element, $depth] = array_pop($stack);
            if (++$count > 20000 || $depth > 48 || ! in_array($element->localName, $elements[$element->namespaceURI] ?? [], true)) {
                return false;
            }
            $allowed = $element->namespaceURI === self::W ? $wordAttrs : $drawingAttrs;
            if ($element->namespaceURI === self::W && $element->localName === 't') {
                $allowed[] = 'http://www.w3.org/XML/1998/namespace|space';
            }
            if ($element->namespaceURI === self::A && $element->localName === 'blip') {
                $allowed[] = self::R.'|embed';
                $id = $element->getAttributeNS(self::R, 'embed');
                if (! isset($links[$id])) {
                    return false;
                }
                $used[$id] = true;
            }
            if (! self::attrs($element, $allowed)) {
                return false;
            }
            if ($element->namespaceURI === self::A && $element->localName === 'graphicData' && $element->getAttribute('uri') !== self::PIC) {
                return false;
            }
            foreach ($element->childNodes as $child) {
                if ($child instanceof DOMElement) {
                    $stack[] = [$child, $depth + 1];
                } elseif (! $child instanceof DOMText || ($element->localName !== 't' && trim($child->data) !== '')) {
                    return false;
                }
            }
        }

        return array_diff_key($links, $used) === [];
    }
}
