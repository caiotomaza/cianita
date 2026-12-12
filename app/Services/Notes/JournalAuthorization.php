<?php

namespace App\Services\Notes;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;

/** Dentro de transação: vault -> conta -> nota -> revisão. */
final class JournalAuthorization
{
    public static function lock(int $vaultId, ?int $actorId, ?int $epoch = null, ?int $credentialEpoch = null, bool $anyScope = false, ?int $folderId = null): Vault
    {
        abort_if($actorId === null, 403, 'Autor da operacao desconhecido.');
        // Resolver dentro da mesma transação; nunca usar papel recebido do cliente.
        $actor = User::query()->whereKey($actorId)->first();
        abort_if($actor === null || ($credentialEpoch !== null && $actor->credential_epoch !== $credentialEpoch), 403);
        $vault = AccessResolver::lock($actor, $vaultId, 'write', $anyScope, $folderId);
        abort_if($epoch !== null && (int) $vault->authorization_epoch !== $epoch, 409, 'Autorizacao alterada; revisao requer resolucao.');

        return $vault;
    }
}
