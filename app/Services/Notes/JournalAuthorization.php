<?php

namespace App\Services\Notes;

use App\Models\User;
use App\Models\Vault;
use App\Support\VaultMembership;
use Illuminate\Support\Facades\DB;

/** Dentro de transação: vault -> conta -> nota -> revisão. */
final class JournalAuthorization
{
    public static function lock(int $vaultId, ?int $actorId, ?int $epoch = null, ?int $credentialEpoch = null): Vault
    {
        abort_if($actorId === null, 403, 'Autor da operacao desconhecido.');
        $vault = Vault::query()->whereKey($vaultId)->lockForUpdate()->first();
        abort_if($vault === null, 403);
        $actor = User::query()->whereKey($actorId)->lockForUpdate()->first();
        abort_if($actor === null || ! $actor->is_active || ($credentialEpoch !== null && $actor->credential_epoch !== $credentialEpoch), 403);
        // No PostgreSQL, trigger de grant serializa sua mutação na mesma linha
        // de vault. Não tomar lock de pivot em ordem inversa ao trigger.
        $role = DB::table('vault_user')->where('vault_id', $vaultId)
            ->where('user_id', $actorId)->value('role');
        $access = VaultMembership::visibleAccess((int) $vault->owner_id, $actorId, $role);
        abort_unless($access !== null && $access['can_edit'], 403, 'Autorizacao de escrita revogada.');
        abort_if($epoch !== null && (int) $vault->authorization_epoch !== $epoch, 409, 'Autorizacao alterada; revisao requer resolucao.');

        return $vault;
    }
}
