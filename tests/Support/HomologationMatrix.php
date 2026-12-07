<?php

namespace Tests\Support;

use InvalidArgumentException;

/** Verificador documental; não substitui aprovação de escopo ou ensaio operacional. */
final class HomologationMatrix
{
    public static function expected(string $canonical, string $baseline): array
    {
        $expected = [];
        preg_match_all('/^\| ((?:RF|RNF)-\d{2}) \|.*? \| (P[0-3]) \|/m', $canonical, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $id, $priority]) {
            self::require(! isset($expected[$id]));
            $expected[$id] = $priority;
        }
        preg_match_all('/^\| (CX-RN?F-\d{2}) \| (P[0-3]) \|/m', $baseline, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $id, $priority]) {
            self::require(! isset($expected[$id]));
            $expected[$id] = $priority;
        }
        foreach (['RF-' => 18, 'RNF-' => 12, 'CX-RF-' => 37, 'CX-RNF-' => 13] as $prefix => $count) {
            for ($i = 1; $i <= $count; $i++) {
                self::require(isset($expected[$prefix.sprintf('%02d', $i)]));
            }
        }
        self::require(count($expected) === 80);
        foreach (['T' => 9, 'D' => 8] as $prefix => $count) {
            for ($i = 1; $i <= $count; $i++) {
                $id = $prefix.sprintf('%02d', $i);
                self::require(preg_match('/^\| '.preg_quote($id, '/').' \|/m', $baseline) === 1);
                $expected[$id] = '—';
            }
        }

        return $expected;
    }

    public static function inspect(string $matrix, array $expected): array
    {
        $found = [];
        $blocking = [];
        foreach (explode("\n", $matrix) as $line) {
            if (preg_match('/^\| (?:CX-)?(?:RF|RNF)-|^\| [TD]\d/', $line) !== 1) {
                continue;
            }
            $parts = array_map('trim', explode('|', trim($line)));
            self::require(count($parts) === 7 && $parts[0] === '' && $parts[6] === '');
            [, $id, $priority, $status, $evidence, $gap] = $parts;
            self::require(isset($expected[$id]) && ! isset($found[$id]) && $priority === $expected[$id]);
            self::require($evidence !== '' && $gap !== '');
            if (str_starts_with($id, 'D')) {
                self::require(in_array($status, ['PROPOSTA', 'PARCIAL', 'DECIDIDA'], true));
                if ($status !== 'DECIDIDA') {
                    $blocking[] = $id;
                }
            } else {
                self::require(in_array($status, ['VERIFICADO-LAB', 'PARCIAL', 'POC', 'PENDENTE', 'DIFERIDO'], true));
                self::require($status !== 'DIFERIDO' || in_array($priority, ['P2', 'P3'], true));
                if ((in_array($priority, ['P0', 'P1'], true) || str_starts_with($id, 'T')) && $status !== 'VERIFICADO-LAB') {
                    $blocking[] = $id;
                }
            }
            $found[$id] = $status;
        }
        self::require(count($found) === count($expected));
        self::require($blocking !== [] && str_contains($matrix, '**Resultado: BLOQUEADA.**'));

        return ['count' => count($found), 'blocking' => $blocking, 'states' => array_count_values($found)];
    }

    public static function inspectProductGates(string $matrix): array
    {
        $expected = [];
        for ($i = 1; $i <= 7; $i++) {
            $expected['RP-'.sprintf('%02d', $i)] = $i === 7 ? 'MOBILE' : 'WEB';
        }
        for ($i = 1; $i <= 5; $i++) {
            $expected['MOB-'.sprintf('%02d', $i)] = 'MOBILE';
        }
        $found = [];
        foreach (explode("\n", $matrix) as $line) {
            if (preg_match('/^\\| (?:RP|MOB)-/', $line) !== 1) {
                continue;
            }
            $parts = array_map('trim', explode('|', trim($line)));
            self::require(count($parts) === 7 && $parts[0] === '' && $parts[6] === '');
            [, $id, $gate, $status, $evidence, $gap] = $parts;
            self::require(isset($expected[$id]) && ! isset($found[$id]) && $gate === $expected[$id]);
            self::require($status === ($gate === 'WEB' ? 'BLOQUEADO' : 'PLANEJADO'));
            self::require($evidence !== '' && $gap !== '');
            $found[$id] = $gate;
        }
        self::require(count($found) === count($expected));

        return array_count_values($found);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new InvalidArgumentException('Matriz de homologacao incompleta ou incoerente.');
        }
    }
}
