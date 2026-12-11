<?php

namespace App\Services\Identity;

use App\Models\User;
use App\Models\Vault;
use App\Support\Experimental\Access\AclCandidate;
use App\Support\VaultMembership;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Fronteira de autorização do núcleo. Nenhuma informação do cliente concede capacidade. */
final class AccessResolver
{
    /**
     * Nesta etapa, a fonte persistida continua sendo owner_id e o vínculo direto
     * válido. Grupo associado, administrador de instância e papel desconhecido
     * não concedem acesso. A consulta única revalida titularidade e credencial.
     */
    public static function current(User $actor, int $vaultId): ?array
    {
        if (! $actor->is_active || $vaultId < 1) {
            return null;
        }
        $row = DB::table('vaults as v')->crossJoin('users as u')
            ->leftJoin('vault_user as m', function ($join): void {
                $join->on('m.vault_id', '=', 'v.id')->on('m.user_id', '=', 'u.id');
            })
            ->where('v.id', $vaultId)->where('u.id', $actor->id)
            ->where('u.is_active', true)->where('u.credential_epoch', $actor->credential_epoch)
            ->first(['v.owner_id', 'v.name', 'm.role']);
        if ($row === null) {
            return null;
        }
        $owner = (int) $row->owner_id;
        $role = in_array($row->role, VaultMembership::rolesFor('view'), true) ? $row->role : null;
        $descriptor = VaultMembership::visibleAccess($owner, $actor->id, $role);
        if ($descriptor === null) {
            return null;
        }
        $grants = $role === null ? [] : [[
            'vault_id' => $vaultId, 'folder_id' => null, 'principal_type' => 'user',
            'principal_id' => $actor->id, 'role' => $role, 'delegated' => [],
        ]];
        $capabilities = AclCandidate::resolve($vaultId, $owner, $actor->id, true, null, [], [], $grants);
        if ($capabilities === null || ! in_array('read', $capabilities, true)) {
            return null;
        }

        return ['owner_id' => $owner, 'name' => $row->name, 'descriptor' => $descriptor, 'capabilities' => $capabilities];
    }

    public static function allows(User $actor, int $vaultId, string $capability): bool
    {
        return in_array($capability, self::current($actor, $vaultId)['capabilities'] ?? [], true);
    }

    public static function visibleVaults(Builder $query, User $actor): Builder
    {
        if (! $actor->activeNow()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($actor): void {
            $query->where('owner_id', $actor->id)
                ->orWhereHas('members', fn (Builder $members) => $members->whereKey($actor->id)
                    ->whereIn('vault_user.role', VaultMembership::rolesFor('view')));
        })->whereExists(function ($query) use ($actor): void {
            $query->selectRaw('1')->from('users as active_actor')
                ->where('active_actor.id', $actor->id)->where('active_actor.is_active', true)
                ->where('active_actor.credential_epoch', $actor->credential_epoch);
        });
    }

    /** Ordem compartilhada com o journal e identidade: cofre, conta, recurso. */
    public static function lock(User $actor, int $vaultId, string $capability): Vault
    {
        abort_unless(DB::transactionLevel() > 0, 503);
        $vault = Vault::query()->whereKey($vaultId)->lockForUpdate()->first();
        abort_if($vault === null, 403);
        $fresh = User::query()->whereKey($actor->id)->lockForUpdate()->first();
        abort_unless($fresh?->is_active && $fresh->credential_epoch === $actor->credential_epoch
            && self::allows($fresh, $vaultId, $capability), 403);

        return $vault;
    }

    public static function withVault(User $actor, int $vaultId, string $capability, Closure $operation): mixed
    {
        return DB::transaction(fn () => $operation(self::lock($actor, $vaultId, $capability)));
    }
}
