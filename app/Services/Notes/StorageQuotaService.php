<?php

namespace App\Services\Notes;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class StorageQuotaService
{
    public const BYTES_PER_GB = 1024 * 1024 * 1024;

    public function limitBytes(?User $user): int
    {
        return (int) ($user?->storage_limit_bytes ?: max(0, (int) config('cianita.storage_limit_gb')) * self::BYTES_PER_GB);
    }

    public function usedBytes(?User $user): int
    {
        return (int) ($user?->storage_used_bytes ?? 0);
    }

    public function isUnlimited(?User $user): bool
    {
        return $this->limitBytes($user) <= 0;
    }

    public function remainingBytes(?User $user): int
    {
        if ($this->isUnlimited($user)) {
            return PHP_INT_MAX;
        }
        return max(0, $this->limitBytes($user) - $this->usedBytes($user));
    }

    public function percentUsed(?User $user): float
    {
        if ($this->isUnlimited($user)) {
            return 0.0;
        }
        $limit = $this->limitBytes($user);
        if ($limit <= 0) {
            return 0.0;
        }
        return min(100.0, (float) ($this->usedBytes($user) / $limit * 100.0));
    }

    /** Verifica se há cota disponível para gravar $additionalBytes para o titular do cofre. Lança 409 se exceder. */
    public function ensureCapacity(User $actor, int $additionalBytes): void
    {
        if ($this->isUnlimited($actor)) {
            return;
        }
        $used = $this->usedBytes($actor);
        $limit = $this->limitBytes($actor);
        if ($used + $additionalBytes > $limit) {
            abort(409, 'Cota de armazenamento excedida.');
        }
    }

    /** Atualiza o consumo de bytes do usuário dentro de uma transação ativa (caller deve estar em transação). */
    public function recordUsage(User $user, int $deltaBytes): void
    {
        DB::table('users')->where('id', $user->getKey())->increment('storage_used_bytes', max(0, $deltaBytes));
    }
}
