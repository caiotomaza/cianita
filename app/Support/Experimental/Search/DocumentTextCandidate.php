<?php

namespace App\Support\Experimental\Search;

use App\Support\Experimental\Documents\PreviewJobCandidate;
use App\Support\Experimental\Documents\XlsxPackageCandidate;

/** Projeção de texto de laboratório; nunca recebe resultado de cliente ou fonte não aprovada. */
final class DocumentTextCandidate
{
    public const EXTRACTOR = 'document-text-v1';

    public const MAX_BYTES = 65536;

    private const MAX_PAGES = 32;

    public static function key(array $source): ?string
    {
        foreach (['id', 'sha256', 'source_sha256', 'format', 'policy', 'renderer', 'state'] as $field) {
            if (! is_string($source[$field] ?? null)) {
                return null;
            }
        }
        if (! is_int($source['vault_id'] ?? null) || ! is_int($source['version'] ?? null)
            || $source['state'] !== 'committed'
            || preg_match('/\A[0-9a-f]{64}\z/', $source['source_sha256']) !== 1) {
            return null;
        }
        $renderer = match ($source['format']) {
            'pdf', 'docx' => 'pdfjs-6.5.438',
            'xlsx' => 'xlsx-grid-v1',
            default => null,
        };
        if ($renderer === null || $renderer !== $source['renderer']
            || ($source['format'] !== 'docx' && $source['sha256'] !== $source['source_sha256'])) {
            return null;
        }
        $original = PreviewJobCandidate::key($source['vault_id'], $source['id'], $source['version'], $source['sha256'], $renderer, $source['policy']);

        return $original === null ? null : hash('sha256', $original.':'.$source['format'].':'.$source['source_sha256'].':'.self::EXTRACTOR);
    }

    /** Apenas segmentos já produzidos pelo parser aprovado; rejeita excesso, não publica texto parcial. */
    public static function pages(array $pages): ?string
    {
        if (! array_is_list($pages) || $pages === [] || count($pages) > self::MAX_PAGES) {
            return null;
        }

        return self::join($pages);
    }

    /** Somente a projeção de abas visíveis do XlsxPackageCandidate. Não lê o XML nem fórmulas. */
    public static function workbook(array $parsed, string $sourceHash): ?string
    {
        if (($parsed['renderer'] ?? null) !== 'xlsx-grid-v1' || ($parsed['sha256'] ?? null) !== $sourceHash
            || ! is_array($parsed['sheets'] ?? null) || ! array_is_list($parsed['sheets'])
            || $parsed['sheets'] === [] || count($parsed['sheets']) > 8) {
            return null;
        }
        $parts = [];
        $count = 0;
        $bytes = 0;
        foreach ($parsed['sheets'] as $sheet) {
            if (! is_array($sheet) || array_diff(array_keys($sheet), ['name', 'rows', 'cols', 'cells']) !== []
                || ! is_string($sheet['name'] ?? null) || ! is_array($sheet['cells'] ?? null)
                || ! array_is_list($sheet['cells'])) {
                return null;
            }
            foreach ($sheet['cells'] as $cell) {
                if (++$count > 20000 || ! is_array($cell) || array_diff(array_keys($cell), ['row', 'col', 'kind', 'value', 'cached']) !== []
                    || ! is_bool($cell['cached'] ?? null) || ! array_key_exists('value', $cell)
                    || ! in_array($cell['kind'] ?? null, ['text', 'number', 'boolean', 'date', 'date_serial_1900', 'date_serial_1904', 'error', 'blank', 'missing_cache'], true)) {
                    return null;
                }
                // Política conservadora: não indexar expressões, caches de fórmula, erros ou nomes de abas.
                if ($cell['cached'] || in_array($cell['kind'], ['error', 'blank', 'missing_cache'], true)) {
                    continue;
                }
                if (! is_string($cell['value']) || strlen($cell['value']) > 1024 || ($bytes += strlen($cell['value']) + 1) > self::MAX_BYTES) {
                    return null;
                }
                $parts[] = $cell['value'];
            }
        }

        return self::join($parts);
    }

    private static function join(array $parts): ?string
    {
        $text = '';
        foreach ($parts as $part) {
            if (! is_string($part) || strlen($part) > self::MAX_BYTES
                || preg_match('//u', $part) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $part) !== 0
                || strlen($text) + strlen($part) + 1 > self::MAX_BYTES) {
                return null;
            }
            $text .= $part."\n";
        }

        return trim($text);
    }

    /**
     * Envelope interno do executor, não comprova scanner/sandbox ou aprovação por si só.
     * Vínculo exato à origem, versão, política e derivado (DOCX).
     */
    public static function project(array $source, array $output, bool $authorized, bool $approved, bool $sandboxVerified): ?array
    {
        $key = self::key($source);
        if (! $authorized || ! $approved || ! $sandboxVerified || $key === null
            || ($output['key'] ?? null) !== $key || ($output['source_sha256'] ?? null) !== $source['source_sha256']) {
            return null;
        }
        $payload = $output['payload'] ?? null;
        if (! is_array($payload)) {
            return null;
        }
        $text = $source['format'] === 'xlsx'
            ? self::workbook($payload, $source['source_sha256'])
            : self::pages($payload);
        if ($text === null) {
            return null;
        }
        $fold = SearchTextCandidate::fold($text);
        $snippet = SearchTextCandidate::snippet($text);
        if ($fold === null || $snippet === null || strlen($fold) > self::MAX_BYTES) {
            return null;
        }

        return [
            'key' => $key, 'state' => $fold === '' ? 'no_text' : 'ready',
            'text_sha256' => hash('sha256', $text), 'text_fold' => $fold,
            'snippet' => $snippet,
        ];
    }

    /** Admissão pura: limites propostos de laboratório, sem reserva concorrente ou fila real. */
    public static function admit(int $pending, int $reservedBytes, int $incomingBytes, int $maxPending, int $maxBytes): bool
    {
        return $pending >= 0 && $reservedBytes >= 0 && $incomingBytes > 0 && $maxPending > 0
            && $maxBytes > 0 && $pending < $maxPending && $reservedBytes <= $maxBytes
            && $incomingBytes <= $maxBytes - $reservedBytes;
    }
}
