<?php

namespace App\Services\Notes;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/** Leitura derivada e limitada; nunca executa macros, fórmulas, links ou HTML do arquivo. */
final class DocumentPreview
{
    private const TEXT_LIMIT = 1024 * 1024;

    public static function describe(string $path, string $filename, int $budget): array
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = self::inlineMime($path, $filename);
        if ($mime !== null) {
            return ['kind' => $mime === 'application/pdf' ? 'pdf' : 'image'];
        }
        if (in_array($extension, ['txt', 'csv', 'tsv', 'json', 'xml', 'yaml', 'yml', 'log', 'ini'], true)) {
            $limit = min(self::TEXT_LIMIT, $budget);
            if ($limit < 1) { return ['kind' => 'unavailable']; }
            $text = file_get_contents($path, false, null, 0, $limit + 1);
            if (! is_string($text)) { return ['kind' => 'unavailable']; }
            $truncated = strlen($text) > $limit;
            $text = substr($text, 0, $limit);
            if ($truncated) { $text = mb_strcut($text, 0, max(0, strlen($text) - 4), 'UTF-8'); }
            if (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) { return ['kind' => 'unavailable']; }
            return ['kind' => 'text', 'sections' => [['name' => $filename, 'rows' => [[$text]]]], 'truncated' => $truncated];
        }
        if (! in_array($extension, ['docx', 'xlsx', 'pptx'], true) || $budget < 1) {
            return ['kind' => 'unavailable'];
        }
        return self::office($path, $extension, $budget);
    }

    /** Somente formatos passivos conhecidos e assinatura/MIME compatíveis. PDF usa leitor nativo em outra aba. */
    public static function inlineMime(string $path, string $filename): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $expected = match ($extension) {
            'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', default => null,
        };
        if ($expected === null || (new \finfo(FILEINFO_MIME_TYPE))->file($path) !== $expected) { return null; }
        if ($extension === 'pdf') {
            return str_starts_with((string) file_get_contents($path, false, null, 0, 5), '%PDF-') ? $expected : null;
        }
        $info = @getimagesize($path);
        // Limite de decodificação da prévia, não de armazenamento/importação.
        return $info !== false && ($info['mime'] ?? '') === $expected && $info[0] > 0 && $info[1] > 0
            && $info[0] <= intdiv(64000000, $info[1]) ? $expected : null;
    }

    private static function xml(ZipArchive $zip, int $index, int &$remaining): DOMXPath
    {
        $stat = $zip->statIndex($index);
        if ($stat === false || ($stat['encryption_method'] ?? -1) !== ZipArchive::EM_NONE
            || $stat['size'] <= 0 || $stat['size'] > $remaining) { throw new RuntimeException('Parte incompatível.'); }
        $remaining -= $stat['size'];
        $xml = $zip->getFromIndex($index, $stat['size'] + 1);
        if (! is_string($xml) || strlen($xml) !== $stat['size'] || crc32($xml) !== $stat['crc']
            || ! mb_check_encoding($xml, 'UTF-8') || str_contains($xml, "\0") || str_contains($xml, '<!')) {
            throw new RuntimeException('XML incompatível.');
        }
        $dom = new DOMDocument;
        if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $dom->doctype !== null) {
            throw new RuntimeException('XML incompatível.');
        }
        return new DOMXPath($dom);
    }

    private static function office(string $path, string $extension, int $budget): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) { return ['kind' => 'unavailable']; }
        try {
            // DOM tem amplificação de memória. O orçamento de XML é uma fração do disponível.
            if ($zip->numFiles > max(1, intdiv($budget, 2048))) { return ['kind' => 'unavailable']; }
            $remaining = max(1, intdiv($budget, 8));
            $output = self::TEXT_LIMIT;
            $sections = [];
            $shared = [];
            $parts = [];
            $strings = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($extension === 'xlsx' && $name === 'xl/sharedStrings.xml') { $strings = $i; }
                $match = match ($extension) {
                    'docx' => $name === 'word/document.xml',
                    'xlsx' => preg_match('~^xl/worksheets/sheet[0-9]+\.xml$~D', (string) $name) === 1,
                    'pptx' => preg_match('~^ppt/slides/slide[0-9]+\.xml$~D', (string) $name) === 1,
                    default => false,
                };
                if ($match) {
                    if (isset($parts[$name])) { throw new RuntimeException('Partes duplicadas.'); }
                    $parts[$name] = $i;
                }
            }
            uksort($parts, 'strnatcmp');
            if ($strings !== null) {
                $xp = self::xml($zip, $strings, $remaining);
                foreach ($xp->query('//*[local-name()="si"]') as $si) {
                    $value = '';
                    foreach ($xp->query('.//*[local-name()="t"]', $si) as $text) { $value .= $text->textContent; }
                    $shared[] = $value;
                }
                unset($xp);
            }
            $truncated = false;
            foreach ($parts as $name => $index) {
                $xp = self::xml($zip, $index, $remaining);
                $rows = [];
                if ($extension === 'xlsx') {
                    foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                        $cells = [];
                        foreach ($xp->query('./*[local-name()="c"]', $row) as $cell) {
                            if (! $cell instanceof DOMElement) { continue; }
                            $value = $xp->evaluate('string(./*[local-name()="v"])', $cell);
                            if ($cell->getAttribute('t') === 's') { $value = $shared[(int) $value] ?? ''; }
                            elseif ($cell->getAttribute('t') === 'inlineStr') { $value = ''; foreach ($xp->query('.//*[local-name()="t"]', $cell) as $text) { $value .= $text->textContent; } }
                            // Rótulo da célula preserva posição sem criar milhões de colunas vazias.
                            $value = $cell->getAttribute('r').': '.$value;
                            $output -= strlen($value) + 16;
                            if ($output < 0) { $truncated = true; break 2; }
                            $cells[] = $value;
                        }
                        if ($cells !== []) { $rows[] = $cells; }
                    }
                } else {
                    foreach ($xp->query('//*[local-name()="p"]') as $paragraph) {
                        $value = '';
                        foreach ($xp->query('.//*[local-name()="t"]', $paragraph) as $text) { $value .= $text->textContent; }
                        $output -= strlen($value) + 16;
                        if ($output < 0) { $truncated = true; break; }
                        if ($value !== '') { $rows[] = [$value]; }
                    }
                }
                $sections[] = ['name' => $extension === 'docx' ? 'Documento' : ($extension === 'xlsx' ? 'Planilha ' : 'Slide ').(count($sections) + 1), 'rows' => $rows];
                unset($xp);
                if ($truncated) { break; }
            }
            return $sections === [] ? ['kind' => 'unavailable'] : ['kind' => $extension === 'xlsx' ? 'grid' : 'text', 'sections' => $sections, 'truncated' => $truncated, 'office' => true];
        } catch (\Throwable) {
            return ['kind' => 'unavailable'];
        } finally { $zip->close(); }
    }
}
