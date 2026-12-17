<?php

namespace App\Support\Experimental\Integrations;

use SensitiveParameter;

/** PoC sem DNS, cliente HTTP, armazenamento, fila ou egress. */
final class WebhookCandidate
{
    /** Destino exato aprovado pelo operador; somente HTTPS/DNS e IPs globais nesta PoC. */
    public static function destination(string $url, array $allowlist, array $resolvedIps): bool
    {
        if (! in_array($url, $allowlist, true) || ! array_is_list($resolvedIps) || $resolvedIps === []
            || strlen($url) > 2048
            || preg_match('~\Ahttps://([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+)(/[a-zA-Z0-9/_-]+)\z~', $url, $matches) !== 1
            || filter_var($matches[1], FILTER_VALIDATE_IP) !== false
            || preg_match('/\.[a-z][a-z0-9-]*\z/', $matches[1]) !== 1) {
            return false;
        }
        foreach ($resolvedIps as $ip) {
            if (! is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false
                || str_starts_with(strtolower($ip), '::ffff:')) {
                return false;
            }
        }

        return true;
    }

    /** Assinatura vincula versão, assinatura de destino, evento, instante e bytes exatos. */
    public static function sign(#[SensitiveParameter] string $key, string $subscription, string $event, int $timestamp, #[SensitiveParameter] string $body): ?string
    {
        if (strlen($key) !== 32 || ! self::idValid($subscription) || ! self::idValid($event)
            || $timestamp < 1 || strlen($body) > 4096) {
            return null;
        }

        return hash_hmac('sha256', "v1\n".$subscription."\n".$event."\n".$timestamp."\n".$body, $key);
    }

    public static function verify(#[SensitiveParameter] string $key, string $subscription, string $event, int $timestamp, #[SensitiveParameter] string $body, string $signature, int $now, int $window): bool
    {
        if ($window < 1 || $now < 1 || $timestamp > $now || $timestamp < 1 || $now - $timestamp > $window) {
            return false;
        }
        $expected = self::sign($key, $subscription, $event, $timestamp, $body);

        return $expected !== null && hash_equals($expected, $signature);
    }

    /** Chave estável por assinatura de destino e evento; reservar atomicamente após verificar HMAC. */
    public static function deliveryKey(string $subscription, string $event): ?string
    {
        return self::idValid($subscription) && self::idValid($event)
            ? hash('sha256', $subscription.':'.$event) : null;
    }

    /** Classificação pura; não substitui reserva única e transação do consumidor. */
    public static function classify(string $bodyHash, ?string $committedHash): string
    {
        if (! self::hashValid($bodyHash) || ($committedHash !== null && ! self::hashValid($committedHash))) {
            return 'invalid';
        }

        return $committedHash === null ? 'new' : (hash_equals($committedHash, $bodyHash) ? 'duplicate' : 'conflict');
    }

    /** Revalidar o titular antes de cada tentativa; apenas falhas transitórias permitem retry. */
    public static function retryDelay(int $attempt, int $maximum, int $base, int $cap, bool $authorized, bool $transient): ?int
    {
        if (! $authorized || ! $transient || $attempt < 1 || $maximum < 2 || $maximum > 10
            || $attempt >= $maximum || $base < 1 || $cap < $base || $cap > 86400) {
            return null;
        }

        return min($cap, $base * (2 ** ($attempt - 1)));
    }

    private static function idValid(string $id): bool
    {
        return preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $id) === 1;
    }

    private static function hashValid(string $hash): bool
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $hash) === 1;
    }
}
