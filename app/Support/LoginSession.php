<?php

namespace App\Support;

/** Prazo da autenticação no servidor, independente da retenção do storage. */
final class LoginSession
{
    public const KEY = 'cianita.login_session';

    /** Prazo absoluto da sessão revogável. */
    public const MAX_MINUTES = 30 * 24 * 60;

    public static function issue(bool $remember, int $now): array
    {
        return [
            'remember' => $remember,
            'issued_at' => $now,
            'last_seen_at' => $now,
        ];
    }

    public static function valid(mixed $state, int $now, int $idleMinutes): bool
    {
        if (! is_array($state) || ! is_bool($state['remember'] ?? null)
            || ! is_int($state['issued_at'] ?? null) || ! is_int($state['last_seen_at'] ?? null)) {
            return false;
        }

        $issued = $state['issued_at'];
        $seen = $state['last_seen_at'];
        if ($issued < 0 || $seen < $issued || $now < $seen) {
            return false;
        }

        if ($now - $issued >= self::MAX_MINUTES * 60) {
            return false;
        }

        return $state['remember'] || ($idleMinutes > 0 && $now - $seen < $idleMinutes * 60);
    }

    /** Zero publica um cookie de sessão, sem persistência explícita no navegador. */
    public static function cookieExpiry(mixed $state, int $now, int $idleMinutes): int
    {
        return self::valid($state, $now, $idleMinutes) && $state['remember']
            ? $state['issued_at'] + self::MAX_MINUTES * 60
            : 0;
    }
}
