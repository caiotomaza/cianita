<?php

namespace App\Support\Experimental\Documents;

/** Projeção privada candidata, somente resultado do parser confiável; sem HTTP/Gate/DB. */
final class XlsxGridCandidate
{
    private function __construct(
        private readonly array $sheets,
        private readonly string $key,
        public readonly string $hash,
    ) {}

    public static function fromParsed(array $parsed, int $vault, string $document, int $version, string $policy): ?self
    {
        if (($parsed['renderer'] ?? null) !== XlsxPackageCandidate::RENDERER || ! is_string($parsed['sha256'] ?? null)
            || ! is_array($parsed['sheets'] ?? null)) {
            return null;
        }
        $key = PreviewJobCandidate::key($vault, $document, $version, $parsed['sha256'], XlsxPackageCandidate::RENDERER, $policy);
        if ($key === null) {
            return null;
        }

        return new self($parsed['sheets'], $key, hash('sha256', json_encode($parsed['sheets'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)));
    }

    public function key(): string
    {
        return $this->key;
    }

    public function tabs(PreviewJobCandidate $job, int $actor, int $generation, bool $authorized, bool $originalApproved, bool $sandboxVerified): ?array
    {
        if (! $job->readable($this->key, $actor, $generation, $authorized, $originalApproved, $sandboxVerified, $this->hash)) {
            return null;
        }

        return array_map(fn (array $sheet): array => ['name' => $sheet['name'], 'rows' => $sheet['rows'], 'cols' => $sheet['cols']], $this->sheets);
    }

    public function page(PreviewJobCandidate $job, int $actor, int $generation, bool $authorized, bool $originalApproved, bool $sandboxVerified, int $tab, int $row, int $col, int $height, int $width): ?array
    {
        if ($this->tabs($job, $actor, $generation, $authorized, $originalApproved, $sandboxVerified) === null
            || ! isset($this->sheets[$tab]) || $row < 1 || $col < 1 || $height < 1 || $height > 50 || $width < 1 || $width > 20) {
            return null;
        }
        $sheet = $this->sheets[$tab];
        if ($row > max(1, $sheet['rows']) || $col > max(1, $sheet['cols'])) {
            return null;
        }
        $endRow = min($sheet['rows'], $row + $height - 1);
        $endCol = min($sheet['cols'], $col + $width - 1);
        $cells = array_values(array_filter($sheet['cells'], fn (array $cell): bool => $cell['row'] >= $row && $cell['row'] <= $endRow
            && $cell['col'] >= $col && $cell['col'] <= $endCol));

        return ['tab' => $tab, 'row' => $row, 'col' => $col, 'height' => max(0, $endRow - $row + 1), 'width' => max(0, $endCol - $col + 1), 'cells' => $cells];
    }
}
