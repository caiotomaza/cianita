<?php

namespace App\Support\Experimental\Access;

use SensitiveParameter;

/** PoC RFC 6238, sem persistência ou autenticação ativa. */
final class SecondFactorCandidate
{
    public static function verify(#[SensitiveParameter] string $secret, #[SensitiveParameter] string $code, int $now, int $lastStep): ?int
    {
        if (strlen($secret) !== 20 || preg_match('/\A[0-9]{6}\z/', $code) !== 1 || $now < 0 || $lastStep < -1) {
            return null;
        }
        $step = intdiv($now, 30);
        $matches = [];
        for ($candidate = max(0, $step - 1); $candidate <= $step + 1; $candidate++) {
            $digest = hash_hmac('sha1', pack('N2', intdiv($candidate, 4294967296), $candidate % 4294967296), $secret, true);
            $offset = ord($digest[19]) & 15;
            $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;
            $expected = str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
            if (hash_equals($expected, $code)) {
                $matches[] = $candidate;
            }
        }

        return count($matches) === 1 && $matches[0] > $lastStep ? $matches[0] : null;
    }

    /** Código aleatório de 128 bits e chave independente de pelo menos 256 bits, fornecidos pelo servidor. */
    public static function recoveryDigest(#[SensitiveParameter] string $key, int $actor, int $generation, #[SensitiveParameter] string $code): ?string
    {
        if (strlen($key) < 32 || $actor < 1 || $generation < 1 || preg_match('/\A[0-9a-f]{32}\z/', $code) !== 1) {
            return null;
        }

        return hash_hmac('sha256', 'cianita-recovery-v1:'.$actor.':'.$generation.':'.$code, $key);
    }

    /** Consumo em snapshot; não substitui transação/lock. */
    public static function consume(#[SensitiveParameter] string $key, int $actor, int $generation, #[SensitiveParameter] string $code, array $digests, int $now, int $expires, bool $reauthenticated): ?array
    {
        $digest = self::recoveryDigest($key, $actor, $generation, $code);
        if ($digest === null || ! $reauthenticated || $now < 0 || $now >= $expires
            || ! array_is_list($digests) || count($digests) > 32) {
            return null;
        }
        $seen = [];
        $matched = null;
        foreach ($digests as $index => $value) {
            if (! is_string($value) || preg_match('/\A[0-9a-f]{64}\z/', $value) !== 1 || isset($seen[$value])) {
                return null;
            }
            $seen[$value] = true;
            if (hash_equals($value, $digest)) {
                $matched = $index;
            }
        }
        if ($matched === null) {
            return null;
        }
        unset($digests[$matched]);

        return array_values($digests);
    }

    public static function sessionCurrent(int $actor, int $currentActor, int $generation, int $currentGeneration, bool $active, int $authenticatedAt, int $now, int $expires): bool
    {
        return $active && $actor > 0 && $actor === $currentActor && $generation > 0 && $generation === $currentGeneration
            && $authenticatedAt >= 0 && $now >= $authenticatedAt && $now < $expires;
    }
}
