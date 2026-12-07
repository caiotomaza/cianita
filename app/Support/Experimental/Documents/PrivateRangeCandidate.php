<?php

namespace App\Support\Experimental\Documents;

/**
 * Planeja um intervalo de bytes; não abre arquivo, envia headers ou autoriza.
 * Subconjunto candidato: único Range em bytes; múltiplos são recusados.
 */
final class PrivateRangeCandidate
{
    public static function plan(?string $header, int $size): ?array
    {
        if ($size < 0) {
            return null;
        }
        if ($header === null) {
            return ['status' => 200, 'offset' => 0, 'length' => $size, 'content_range' => null];
        }
        if ($size === 0 || strlen($header) > 128 || preg_match('/\Abytes=([0-9]*)-([0-9]*)\z/', $header, $parts) !== 1
            || ($parts[1] === '' && $parts[2] === '')) {
            return null;
        }
        if ($parts[1] === '') {
            $suffix = self::decimal($parts[2]);
            if ($suffix === null || $suffix === 0) {
                return null;
            }
            $start = $size - min($suffix, $size);
            $end = $size - 1;
        } else {
            $start = self::decimal($parts[1]);
            $end = $parts[2] === '' ? $size - 1 : self::decimal($parts[2]);
            if ($start === null || $end === null || $start >= $size || $end < $start) {
                return null;
            }
            $end = min($end, $size - 1);
        }

        return [
            'status' => 206,
            'offset' => $start,
            'length' => $end - $start + 1,
            'content_range' => 'bytes '.$start.'-'.$end.'/'.$size,
        ];
    }

    private static function decimal(string $value): ?int
    {
        $value = ltrim($value, '0');
        $max = (string) PHP_INT_MAX;
        if (strlen($value) > strlen($max) || (strlen($value) === strlen($max) && strcmp($value, $max) > 0)) {
            return null;
        }

        return (int) $value;
    }
}
