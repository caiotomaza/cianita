<?php

namespace App\Support;

use Throwable;

/** Não propaga detalhes de exceções, paths, DSN ou payload. */
final class Readiness
{
    public static function assess(callable $database, callable $redis, callable $storage): array
    {
        $result = [];
        foreach (['database' => $database, 'redis' => $redis, 'storage' => $storage] as $name => $probe) {
            try {
                $result[$name] = $probe() === true ? 'ready' : 'unavailable';
            } catch (Throwable) {
                $result[$name] = 'unavailable';
            }
        }

        return ['ready' => ! in_array('unavailable', $result, true), 'checks' => $result];
    }

    public static function redisPong(mixed $value): bool
    {
        return $value === true || $value === 'PONG' || $value === '+PONG';
    }
}
