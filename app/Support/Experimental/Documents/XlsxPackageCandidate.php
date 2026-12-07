<?php

namespace App\Support\Experimental\Documents;

use DomainException;
use DOMDocument;
use DOMElement;
use DOMText;
use finfo;
use ZipArchive;

/** Parser v1 de subconjunto XLSX; somente cópia exclusiva privada no sandbox. */
final class XlsxPackageCandidate
{
    public const RENDERER = 'xlsx-grid-v1';

    private const S = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const CT = 'http://schemas.openxmlformats.org/package/2006/content-types';

    /** Tetos experimentais (D04 não aprovada), sem extração ou alteração do original. */
    public static function inspect(string $path): ?array
    {
        if (! class_exists(ZipArchive::class) || ! class_exists(DOMDocument::class) || is_link($path) || ! is_file($path)) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size < 4 || $size > 1024 * 1024
            || ! in_array((new finfo(FILEINFO_MIME_TYPE))->file($path), ['application/zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)
            || file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            return null;
        }
        $hash = hash_file('sha256', $path);
        $zip = new ZipArchive;
        if ($hash === false || $zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return null;
        }
        try {
            self::ensure($zip->numFiles >= 4 && $zip->numFiles <= 32);
            $inventory = [];
            $stats = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                self::ensure($stat !== false && isset($stat['encryption_method'], $stat['comp_method'])
                    && in_array($stat['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)
                    && $zip->getExternalAttributesIndex($i, $os, $attributes));
                $type = $os === ZipArchive::OPSYS_UNIX ? (($attributes >> 16) & 0170000) : 0;
                $inventory[] = [
                    'name' => $stat['name'], 'compressed' => $stat['comp_size'], 'expanded' => $stat['size'],
                    'encrypted' => $stat['encryption_method'] !== ZipArchive::EM_NONE,
                    'symlink' => $type === 0120000,
                    'regular' => in_array($type, [0, 0100000], true) && ! str_ends_with($stat['name'], '/'),
                ];
                $stats[] = $stat;
            }
            self::ensure(OoxmlInventoryCandidate::accepts('xlsx', $inventory, 32, 2 * 1024 * 1024, 100, 3));
            $parts = [];
            foreach ($stats as $i => $stat) {
                $name = $stat['name'];
                self::ensure(in_array($name, ['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/sharedStrings.xml', 'xl/styles.xml'], true)
                    || preg_match('~\Axl/worksheets/sheet[1-9][0-9]{0,2}\.xml\z~', $name) === 1);
                self::ensure($stat['size'] > 0);
                $data = $zip->getFromIndex($i, $stat['size'] + 1);
                self::ensure($data !== false && strlen($data) === $stat['size'] && crc32($data) === $stat['crc']);
                $parts[$name] = self::xml($data);
            }
            $sheets = self::workbook($parts);
            self::ensure(hash_file('sha256', $path) === $hash
                && strlen(json_encode($sheets, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) <= 4 * 1024 * 1024);

            return ['sha256' => $hash, 'size' => $size, 'renderer' => self::RENDERER, 'sheets' => $sheets];
        } catch (DomainException) {
            return null;
        } finally {
            $zip->close();
        }
    }

    private static function ensure(bool $valid): void
    {
        if (! $valid) {
            throw new DomainException('Pacote incompatível.');
        }
    }

    private static function xml(string $data): DOMElement
    {
        self::ensure(preg_match('//u', $data) === 1 && ! str_contains($data, "\0"));
        $data = preg_replace('/\A\xEF\xBB\xBF/', '', $data);
        $data = preg_replace('/\A<\?xml version="1\.0"(?: encoding="UTF-8")?(?: standalone="(?:yes|no)")?\?>/i', '', $data);
        self::ensure(trim($data) !== '' && ! str_contains($data, '<!') && ! str_contains($data, '<?'));
        $dom = new DOMDocument;
        self::ensure($dom->loadXML($data, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) && $dom->doctype === null);

        return $dom->documentElement;
    }

    private static function element(DOMElement $node, string $ns, string $name, array $attrs = []): void
    {
        self::ensure($node->namespaceURI === $ns && $node->localName === $name);
        foreach ($node->attributes as $attr) {
            self::ensure(in_array(($attr->namespaceURI ?? '').'|'.$attr->localName, $attrs, true) && strlen($attr->value) <= 512);
        }
    }

    /** Estrutura apenas com elementos e whitespace, sem conteúdo misto. */
    private static function children(DOMElement $node): array
    {
        $result = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $result[] = $child;
            } else {
                self::ensure($child instanceof DOMText && trim($child->data) === '');
            }
        }

        return $result;
    }

    private static function text(DOMElement $node, string $name, array $attrs = []): string
    {
        self::element($node, self::S, $name, $attrs);
        foreach ($node->childNodes as $child) {
            self::ensure($child instanceof DOMText);
        }
        $value = $node->textContent;
        self::ensure(strlen($value) <= 1024 && preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $value) === 0);

        return $value;
    }

    private static function types(array $parts): void
    {
        self::ensure(isset($parts['[Content_Types].xml']));
        $root = $parts['[Content_Types].xml'];
        self::element($root, self::CT, 'Types');
        $expected = [];
        foreach (array_keys($parts) as $name) {
            if (! str_ends_with($name, '.rels') && $name !== '[Content_Types].xml') {
                $suffix = match ($name) {
                    'xl/workbook.xml' => 'sheet.main+xml',
                    'xl/sharedStrings.xml' => 'sharedStrings+xml',
                    'xl/styles.xml' => 'styles+xml',
                    default => 'worksheet+xml',
                };
                $expected['/'.$name] = 'application/vnd.openxmlformats-officedocument.spreadsheetml.'.$suffix;
            }
        }
        $defaults = [];
        foreach (self::children($root) as $node) {
            if ($node->localName === 'Default') {
                self::element($node, self::CT, 'Default', ['|Extension', '|ContentType']);
                $ext = $node->getAttribute('Extension');
                $mime = match ($ext) {
                    'rels' => 'application/vnd.openxmlformats-package.relationships+xml',
                    'xml' => 'application/xml',
                    default => null,
                };
                self::ensure($mime !== null && ! isset($defaults[$ext]) && $node->getAttribute('ContentType') === $mime);
                $defaults[$ext] = true;
            } else {
                self::element($node, self::CT, 'Override', ['|PartName', '|ContentType']);
                $name = $node->getAttribute('PartName');
                self::ensure(isset($expected[$name]) && $node->getAttribute('ContentType') === $expected[$name]);
                unset($expected[$name]);
            }
            self::ensure(self::children($node) === []);
        }
        self::ensure($expected === [] && isset($defaults['rels']));
    }

    private static function relationships(DOMElement $root, bool $package, array $parts): array
    {
        self::element($root, self::REL, 'Relationships');
        $links = [];
        foreach (self::children($root) as $node) {
            self::element($node, self::REL, 'Relationship', ['|Id', '|Type', '|Target']);
            self::ensure(self::children($node) === []);
            $id = $node->getAttribute('Id');
            $target = $node->getAttribute('Target');
            $type = $node->getAttribute('Type');
            self::ensure(preg_match('/\ArId[1-9][0-9]{0,5}\z/', $id) === 1 && ! isset($links[$id]));
            if ($package) {
                self::ensure($target === 'xl/workbook.xml' && $type === self::R.'/officeDocument');
            } else {
                $kind = match ($target) {
                    'sharedStrings.xml' => 'sharedStrings',
                    'styles.xml' => 'styles',
                    default => 'worksheet',
                };
                self::ensure(($kind !== 'worksheet' || preg_match('~\Aworksheets/sheet[1-9][0-9]{0,2}\.xml\z~', $target) === 1)
                    && $type === self::R.'/'.$kind);
                $target = 'xl/'.$target;
            }
            self::ensure(isset($parts[$target]) && ! in_array($target, $links, true));
            $links[$id] = $target;
        }
        self::ensure(! $package || count($links) === 1);

        return $links;
    }

    private static function workbook(array $parts): array
    {
        self::ensure(isset($parts['xl/workbook.xml'], $parts['_rels/.rels'], $parts['xl/_rels/workbook.xml.rels']));
        self::types($parts);
        self::relationships($parts['_rels/.rels'], true, $parts);
        $links = self::relationships($parts['xl/_rels/workbook.xml.rels'], false, $parts);
        $expected = array_diff(array_keys($parts), ['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels']);
        self::ensure(array_diff($expected, $links) === []);
        $strings = isset($parts['xl/sharedStrings.xml']) ? self::strings($parts['xl/sharedStrings.xml']) : [];
        $styles = isset($parts['xl/styles.xml']) ? self::styles($parts['xl/styles.xml']) : [0];
        $root = $parts['xl/workbook.xml'];
        self::element($root, self::S, 'workbook');
        $children = self::children($root);
        $epoch = '1900';
        if (isset($children[0]) && $children[0]->localName === 'workbookPr') {
            $pr = array_shift($children);
            self::element($pr, self::S, 'workbookPr', ['|date1904']);
            self::ensure(self::children($pr) === [] && in_array($pr->getAttribute('date1904'), ['', '0', '1', 'false', 'true'], true));
            $epoch = in_array($pr->getAttribute('date1904'), ['1', 'true'], true) ? '1904' : '1900';
        }
        self::ensure(count($children) === 1);
        self::element($children[0], self::S, 'sheets');
        $nodes = self::children($children[0]);
        self::ensure(count($nodes) >= 1 && count($nodes) <= 8);
        $seen = [];
        $names = [];
        $ids = [];
        $visible = [];
        $cells = 0;
        $projected = 0;
        foreach ($nodes as $node) {
            self::element($node, self::S, 'sheet', ['|name', '|sheetId', '|state', self::R.'|id']);
            $name = $node->getAttribute('name');
            $sheetId = $node->getAttribute('sheetId');
            $fold = mb_convert_case($name, MB_CASE_FOLD, 'UTF-8');
            $state = $node->getAttribute('state');
            $target = $links[$node->getAttributeNS(self::R, 'id')] ?? '';
            self::ensure(self::children($node) === [] && mb_strlen($name, 'UTF-8') >= 1 && mb_strlen($name, 'UTF-8') <= 31
                && preg_match('~[\p{C}\[\]:*?/\\\\]~u', $name) === 0
                && preg_match('/\A[1-9][0-9]{0,8}\z/', $sheetId) === 1
                && ! isset($ids[$sheetId]) && ! isset($names[$fold])
                && in_array($state, ['', 'visible', 'hidden', 'veryHidden'], true)
                && str_starts_with($target, 'xl/worksheets/') && ! isset($seen[$target]));
            $ids[$sheetId] = true;
            $names[$fold] = true;
            $seen[$target] = true;
            $sheet = self::sheet($parts[$target], $strings, $styles, $epoch, $cells, $projected);
            if ($state === '' || $state === 'visible') {
                $visible[] = ['name' => $name, ...$sheet];
            }
        }
        foreach ($links as $target) {
            self::ensure(! str_starts_with($target, 'xl/worksheets/') || isset($seen[$target]));
        }
        self::ensure($visible !== []);

        return $visible;
    }

    private static function strings(DOMElement $root): array
    {
        self::element($root, self::S, 'sst', ['|count', '|uniqueCount']);
        $strings = [];
        foreach (self::children($root) as $node) {
            self::element($node, self::S, 'si');
            $children = self::children($node);
            self::ensure(count($children) === 1 && count($strings) < 20000);
            $strings[] = self::text($children[0], 't', ['http://www.w3.org/XML/1998/namespace|space']);
        }

        return $strings;
    }

    /** Apenas formato geral e datas seriais explícitas; não renderiza formatação arbitrária. */
    private static function styles(DOMElement $root): array
    {
        self::element($root, self::S, 'styleSheet');
        $children = self::children($root);
        self::ensure(count($children) === 1);
        self::element($children[0], self::S, 'cellXfs', ['|count']);
        $styles = [];
        foreach (self::children($children[0]) as $node) {
            self::element($node, self::S, 'xf', ['|numFmtId']);
            $id = $node->getAttribute('numFmtId');
            self::ensure(self::children($node) === [] && in_array($id, ['0', '14', '15', '16', '17', '22'], true) && count($styles) < 64);
            $styles[] = (int) $id;
        }
        self::ensure($styles !== [] && $styles[0] === 0);

        return $styles;
    }

    private static function sheet(DOMElement $root, array $strings, array $styles, string $epoch, int &$total, int &$projected): array
    {
        self::element($root, self::S, 'worksheet');
        $children = self::children($root);
        self::ensure(count($children) === 1);
        self::element($children[0], self::S, 'sheetData');
        $rows = 0;
        $cols = 0;
        $data = [];
        foreach (self::children($children[0]) as $row) {
            self::element($row, self::S, 'row', ['|r']);
            $r = $row->getAttribute('r');
            self::ensure(preg_match('/\A[1-9][0-9]{0,3}\z/', $r) === 1 && (int) $r > $rows && (int) $r <= 2000);
            $rows = (int) $r;
            $previous = 0;
            foreach (self::children($row) as $cell) {
                self::element($cell, self::S, 'c', ['|r', '|t', '|s']);
                $total++;
                self::ensure($total <= 20000 && preg_match('/\A([A-Z]{1,2})([1-9][0-9]{0,3})\z/', $cell->getAttribute('r'), $match) === 1 && $match[2] === $r);
                $col = 0;
                foreach (str_split($match[1]) as $letter) {
                    $col = $col * 26 + ord($letter) - 64;
                }
                self::ensure($col > $previous && $col <= 128);
                $previous = $col;
                $cols = max($cols, $col);
                $value = self::cell($cell, $strings, $styles, $epoch);
                $projected += strlen($value['value'] ?? '') + 96;
                self::ensure($projected <= 2 * 1024 * 1024);
                $data[] = ['row' => $rows, 'col' => $col, ...$value];
            }
        }

        return ['rows' => $rows, 'cols' => $cols, 'cells' => $data];
    }

    private static function cell(DOMElement $node, array $strings, array $styles, string $epoch): array
    {
        $type = $node->getAttribute('t') ?: 'n';
        $style = $node->getAttribute('s') ?: '0';
        self::ensure(in_array($type, ['n', 's', 'inlineStr', 'str', 'b', 'e', 'd'], true)
            && preg_match('/\A(?:0|[1-9][0-9]?)\z/', $style) === 1 && isset($styles[(int) $style]));
        $children = self::children($node);
        $formula = isset($children[0]) && $children[0]->localName === 'f';
        if ($formula) {
            $expression = self::text(array_shift($children), 'f');
            // Subconjunto lexical inerte, sem funções externas, DDE, referências a outras abas,
            // nomes definidos, strings, macros ou fórmulas compartilhadas/array.
            self::ensure($expression !== '' && preg_match('/\A(?:SUM|[A-Z]{1,2}[1-9][0-9]{0,3}|[0-9.+*\/(),: -])+\z/', $expression) === 1);
        }
        if ($type === 'inlineStr') {
            self::ensure(! $formula && count($children) === 1);
            self::element($children[0], self::S, 'is');
            $inner = self::children($children[0]);
            self::ensure(count($inner) === 1);

            return ['kind' => 'text', 'value' => self::text($inner[0], 't', ['http://www.w3.org/XML/1998/namespace|space']), 'cached' => false];
        }
        self::ensure(count($children) <= 1);
        $value = $children === [] ? null : self::text($children[0], 'v');
        if ($value === null || ($value === '' && $type !== 'str')) {
            return ['kind' => $formula ? 'missing_cache' : 'blank', 'value' => null, 'cached' => false];
        }
        if ($type === 's') {
            self::ensure(preg_match('/\A(?:0|[1-9][0-9]{0,4})\z/', $value) === 1 && isset($strings[(int) $value]));
            $value = $strings[(int) $value];
            $kind = 'text';
        } elseif ($type === 'n') {
            self::ensure(strlen($value) <= 128 && preg_match('/\A[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]{1,3})?\z/', $value) === 1 && is_finite((float) $value));
            $kind = $styles[(int) $style] === 0 ? 'number' : 'date_serial_'.$epoch;
        } elseif ($type === 'b') {
            self::ensure(in_array($value, ['0', '1'], true));
            $kind = 'boolean';
        } elseif ($type === 'd') {
            self::ensure(preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $date) === 1
                && checkdate((int) $date[2], (int) $date[3], (int) $date[1]));
            $kind = 'date';
        } elseif ($type === 'e') {
            self::ensure(in_array($value, ['#NULL!', '#DIV/0!', '#VALUE!', '#REF!', '#NAME?', '#NUM!', '#N/A'], true));
            $kind = 'error';
        } else {
            $kind = 'text';
        }

        return ['kind' => $kind, 'value' => $value, 'cached' => $formula];
    }
}
