<?php

namespace App\Services\Notes;

/** Admission budget for the existing in-memory transport, not a storage quota. */
final class ImportCapacity
{
    public static function bytes(string $limit): int
    {
        $limit = trim($limit);
        if (! preg_match('/\A(\d+)\s*([KMG]?)\z/i', $limit, $matches)) {
            return 0;
        }

        return (int) min(PHP_INT_MAX, (float) $matches[1] * (1024 ** array_search(strtoupper($matches[2]), ['', 'K', 'M', 'G'], true)));
    }

    public static function budget(): array
    {
        $memory = self::bytes((string) ini_get('memory_limit'));
        // Sem limite PHP explícito: não presumir memória infinita. Usar memória disponível do Linux e cgroup.
        if ($memory === 0) {
            $memory = PHP_INT_MAX;
        }
        if (preg_match('/^MemAvailable:\s+(\d+) kB/m', (string) @file_get_contents('/proc/meminfo'), $m)) {
            $memory = min($memory, (int) $m[1] * 1024);
        }
        $max = self::bytes((string) @file_get_contents('/sys/fs/cgroup/memory.max'));
        $used = self::bytes((string) @file_get_contents('/sys/fs/cgroup/memory.current'));
        if ($max > 0) {
            $memory = min($memory, max(0, $max - $used));
        }
        if ($memory === PHP_INT_MAX) {
            throw new \RuntimeException('Capacidade de memória não identificada; configure memory_limit do PHP.');
        }
        $disk = @disk_free_space(\Illuminate\Support\Facades\Storage::disk('local')->path(''));
        $temp = @disk_free_space(sys_get_temp_dir());
        $available = max(0, $memory - memory_get_usage(true));
        // JSON/base64, manifesto, índices e cópias PHP coexistem. Reserva conservadora.
        $bytes = (int) min(intdiv($available, 8), (int) ($disk ?: 0) / 2, (int) ($temp ?: 0) / 2);
        $post = self::bytes((string) ini_get('post_max_size'));
        if ($post > 0) {
            $bytes = min($bytes, intdiv($post, 2));
        }

        return ['bytes' => $bytes, 'entries' => max(0, intdiv($available, 32768))];
    }
}
