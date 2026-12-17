<?php

namespace App\Services\Notes;

use App\Models\NoteRevision;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class TrashRetention
{
    public const DAYS = 30;

    public static function expired(mixed $deletedAt): bool
    {
        return $deletedAt !== null && \Illuminate\Support\Carbon::parse($deletedAt)->lte(now()->subDays(self::DAYS));
    }

    public function vault(User $actor, int $id, bool $restore): void
    {
        DB::transaction(function () use ($actor, $id, $restore): void {
            AccessResolver::serialize();
            abort_unless($actor->activeNow(), 403);
            $vault = Vault::withTrashed()->where('owner_id', $actor->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($vault->purged_at !== null || ($restore && self::expired($vault->deleted_at)), 410, 'Prazo de restauração encerrado.');
            abort_if($vault->trashed() !== $restore, 409);
            // Não descartar ou esconder uma publicação incerta.
            abort_if(NoteRevision::query()->where('vault_id', $id)->where('status', 'prepared')->exists(), 409,
                'Há gravações pendentes; reconcilie antes de excluir ou restaurar.');
            $vault->increment('authorization_epoch');
            if ($restore) {
                $vault->restore();
            } else {
                $vault->delete();
            }
        });
    }

    /** Retirada de metadados e registro dos objetos conhecidos na mesma transação. */
    private function retireNote(object $note): void
    {
        $revisions = NoteRevision::query()->where('note_id', $note->id)->where('vault_id', $note->vault_id)->get();
        foreach ($revisions as $revision) {
            DB::table('trash_file_cleanup')->insertOrIgnore(['path' => $revision->storagePath(), 'sha256' => $revision->sha256]);
        }
        if ($note->original_sha256 !== null) {
            DB::table('trash_file_cleanup')->insertOrIgnore(['path' => 'vaults/'.$note->vault_id.'/notes/'.$note->id.'/original.bin', 'sha256' => $note->original_sha256]);
        }
        // Um objeto legado pode coexistir com a baseline. Nunca inferir outros caminhos.
        DB::table('trash_file_cleanup')->insertOrIgnore(['path' => 'vaults/'.$note->vault_id.'/notes/'.$note->id.'.md', 'sha256' => null]);
        DB::table('notes')->where('id', $note->id)->update(['revision_id' => null]);
        NoteRevision::query()->where('note_id', $note->id)->where('vault_id', $note->vault_id)->delete();
        DB::table('notes')->where('id', $note->id)->delete();
    }

    public function purge(?User $actor = null): array
    {
        $count = 0;
        $failed = 0;
        // Operação manual somente para titular autenticado e sob o gate de recuperação.
        // O guard também vale para chamadas de console ou internas sem ator.
        abort_unless(config('trash.auto_purge'), 503, 'Limpeza física desabilitada.');
        if ($actor !== null) {
            abort_unless($actor->activeNow(), 503);
        }
        $cutoff = $actor === null ? now()->subDays(self::DAYS) : now();
        $vaultIds = Vault::withTrashed()->whereNull('purged_at')->when($actor !== null, fn ($q) => $q->where('owner_id', $actor->id))->orderBy('id')->pluck('id');
        // A seleção é revalidada sob o mesmo lock global de autorização/journal.
        foreach ($vaultIds as $id) {
            try {
                $count += DB::transaction(function () use ($id, $cutoff, $actor): int {
                    AccessResolver::serialize();
                    $vault = Vault::withTrashed()->whereKey($id)->lockForUpdate()->first();
                    if ($vault === null || $vault->purged_at !== null || ($actor !== null && (! $actor->activeNow() || $vault->owner_id !== $actor->id))) {
                        return 0;
                    }
                    $all = $vault->trashed() && $vault->deleted_at->lte($cutoff);
                    // Um cofre na lixeira mantém a árvore intacta até expirar.
                    if ($vault->trashed() && ! $all) {
                        return 0;
                    }
                    $notes = DB::table('notes')->where('vault_id', $id);
                    if (! $all) {
                        $notes->whereNotNull('deleted_at')->where('deleted_at', '<=', $cutoff);
                    }
                    $removed = 0;
                    foreach ($notes->orderBy('id')->lockForUpdate()->get() as $note) {
                        if (NoteRevision::query()->where('note_id', $note->id)->where('status', 'prepared')->exists()) {
                            if ($all || $actor !== null) {
                                throw new \RuntimeException('Journal pendente.');
                            }
                            continue;
                        }
                        $this->retireNote($note);
                        $removed++;
                    }
                    if ($all) {
                        // Preservar tombstone sem nome, ACL e referências administrativas; não é restaurável.
                        $vault->forceFill(['purged_at' => now(), 'name' => 'Cofre excluído'])->save();
                        $removed++;
                    } else {
                        // Remover folhas expiradas sem referências; repetir para subárvores.
                        do {
                            $deleted = DB::table('folders as f')->where('f.vault_id', $id)->whereNotNull('f.archived_at')->where('f.archived_at', '<=', $cutoff)
                                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('folders as child')->whereColumn('child.parent_id', 'f.id')->whereColumn('child.vault_id', 'f.vault_id'))
                                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('notes as n')->whereColumn('n.folder_id', 'f.id')->whereColumn('n.vault_id', 'f.vault_id'))
                                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('acl_grants as a')->whereColumn('a.folder_id', 'f.id')->whereColumn('a.vault_id', 'f.vault_id'))
                                ->delete();
                            $removed += $deleted;
                        } while ($deleted > 0);
                        if ($removed > 0) {
                            $vault->increment('tree_version');
                        }
                        if ($actor !== null && DB::table('folders')->where('vault_id', $id)->whereNotNull('archived_at')->where('archived_at', '<=', $cutoff)->exists()) {
                            // Não retirar ACL ou mover itens ativos para forçar uma limpeza.
                            throw new \RuntimeException('Pasta ainda referenciada; limpeza manual adiada.');
                        }
                    }
                    return $removed;
                });
            } catch (\Throwable) {
                $failed++;
                Log::warning('trash_purge_deferred', ['vault_id' => $id]);
            }
        }
        // Somente após commit. Repetível após interrupção. Nunca varrer órfãos.
        $cleanup = DB::table('trash_file_cleanup');
        if ($actor !== null) {
            $ownedIds = Vault::withTrashed()->where('owner_id', $actor->id)->pluck('id');
            $cleanup->where(function ($q) use ($ownedIds): void {
                $q->whereRaw('1 = 0');
                foreach ($ownedIds as $id) {
                    $q->orWhere('path', 'like', 'vaults/'.(int) $id.'/%');
                }
            });
        }
        foreach ($cleanup->orderBy('path')->get() as $item) {
            try {
                (new DurableMarkdown)->removeRetired($item->path, $item->sha256);
                DB::table('trash_file_cleanup')->where('path', $item->path)->delete();
            } catch (\Throwable) {
                $failed++;
                Log::warning('trash_cleanup_deferred');
            }
        }
        return ['removed' => $count, 'deferred' => $failed];
    }
}
