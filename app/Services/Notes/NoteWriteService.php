<?php

namespace App\Services\Notes;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\StorageQuotaService;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDOException;
use Throwable;

class NoteWriteService
{
    public const ABORT_REASONS = ['operator_discard', 'actor_revoked', 'missing_content', 'unknown_actor', 'divergent_content'];

    public function __construct(private readonly StorageQuotaService $quota, private readonly ?Closure $checkpoint = null) {}

    public function write(Vault $vault, ?Note $note, string $title, string $body, ?int $expectedVersion = null, ?User $actor = null, ?string $requestId = null, ?int $folderId = null, bool $ownerImport = false, ?array $original = null): Note
    {
        $actorId = $actor?->getKey();
        $credentialEpoch = $actor?->credential_epoch;
        $requestId = $requestId === null ? null : strtolower($requestId);
        $hash = hash('sha256', $body);
        $revision = $this->transact(function () use ($vault, $note, $title, $hash, $body, $expectedVersion, $actorId, $requestId, $credentialEpoch, $folderId, $actor, $ownerImport, $original): NoteRevision {
            $locked = JournalAuthorization::lock($vault->getKey(), $actorId, credentialEpoch: $credentialEpoch, anyScope: $note !== null, folderId: $folderId);
            if ($ownerImport) {
                abort_unless($locked->owner_id === $actorId && AccessResolver::allows($actor, $locked->id, 'import'), 403);
            }
            abort_if($original !== null && (! $ownerImport || $note !== null), 422);
            if ($requestId !== null) {
                abort_unless(Str::isUuid($requestId), 422, 'Identificador de operacao invalido.');
                $existing = NoteRevision::query()->where('vault_id', $locked->getKey())
                    ->where('actor_id', $actorId)->where('request_id', $requestId)->first();
                if ($existing !== null) {
                    $existingNote = $locked->notes()->whereKey($existing->note_id)->lockForUpdate()->firstOrFail();
                    abort_unless(AccessResolver::noteAllows($actor, $existingNote, 'write'), 403);
                    abort_if($existingNote->edit_locked || $existingNote->password_locked, 423, 'Nota bloqueada.');
                    abort_if($note === null && $existingNote->folder_id !== $folderId, 409);
                    abort_unless($existingNote->original_sha256 === ($original['sha256'] ?? null)
                        && $existingNote->original_size === ($original['size'] ?? null), 409);
                    abort_unless($existing->operation === ($note === null ? 'create' : 'update')
                        && ($note === null || $existing->note_id === $note->getKey())
                        && $existing->base_version === ($expectedVersion ?? 0)
                        && $existing->title === $title && hash_equals($existing->sha256, $hash), 409, 'Identificador ja utilizado para outra operacao.');
                    abort_if($existing->status === 'aborted', 409, 'Operacao abortada; use novo identificador.');

                    return $existing;
                }
            }
            $this->quota->ensureCapacity(User::query()->lockForUpdate()->findOrFail($locked->owner_id), strlen($body) + ($original['size'] ?? 0));
            if ($note === null) {
                abort_if($folderId !== null && ! DB::table('folders')->where('vault_id', $locked->id)->where('id', $folderId)->whereNull('archived_at')->exists(), 404);
                $note = $locked->notes()->make(['title' => $title, 'version' => 0]);
                $note->folder_id = $folderId;
                if ($original !== null) {
                    $note->original_sha256 = $original['sha256'];
                    $note->original_size = $original['size'];
                }
                $note->save();
                if ($original !== null) {
                    // O arquivo precede o commit PREPARED. Em falha incerta, preservar órfãos.
                    try {
                        (new DurableMarkdown)->publishOriginal($note->originalPath(), $original['source'], $original['sha256'], $original['size']);
                    } catch (Throwable) {
                        abort(503, 'Original não confirmado; preserve a origem.');
                    }
                }
                $base = 0;
                $operation = 'create';
            } else {
                abort_unless($note->vault_id === $locked->getKey(), 404);
                $note = $locked->notes()->whereKey($note->getKey())->lockForUpdate()->firstOrFail();
                abort_unless(AccessResolver::noteAllows($actor, $note, 'write'), 403);
                abort_if($note->edit_locked || $note->password_locked, 423, 'Nota bloqueada.');
                abort_if($note->original_sha256 !== null, 409, 'Documento somente leitura.');
                abort_if($note->revision_id === null, 503, 'Nota legada: migracao supervisionada necessaria.');
                abort_if($note->version !== $expectedVersion, 409, 'Versao desatualizada. Preserve seu rascunho.');
                abort_if($this->hasPending($note), 409, 'Gravacao pendente de reconciliacao.');
                $this->read($note);
                $base = $note->version;
                $operation = 'update';
            }
            abort_if($base >= 2147483647, 409, 'Limite de versao atingido.');

            return NoteRevision::query()->create([
                'id' => (string) Str::uuid(),
                'note_id' => $note->getKey(),
                'vault_id' => $locked->getKey(),
                'actor_id' => $actorId,
                'authorization_epoch' => (int) $locked->authorization_epoch,
                'request_id' => $requestId,
                'operation' => $operation,
                'base_version' => $base,
                'version' => $base + 1,
                'title' => $title,
                'sha256' => $hash,
                'status' => 'prepared',
            ]);
        });

        $this->checkpoint('after_prepare');
        $this->checkpoint('before_file_write');
        // Locks são mantidos durante a escrita e publicação. Abort/reconcile
        // concorrentes não conseguem invalidar a revisão durante este trecho.
        $result = $this->complete($revision, $body, $credentialEpoch);
        $this->checkpoint('after_commit');

        return $result;
    }

    public function finalize(NoteRevision $revision): Note
    {
        return $this->complete($revision);
    }

    private function complete(NoteRevision $revision, ?string $body = null, ?int $credentialEpoch = null): Note
    {
        return $this->transact(function () use ($revision, $body, $credentialEpoch): Note {
            $actorId = $revision->actor_id;
            $locked = JournalAuthorization::lock($revision->vault_id, $actorId, credentialEpoch: $credentialEpoch, anyScope: true);
            $note = Note::withTrashed()->where('vault_id', $locked->getKey())->whereKey($revision->note_id)->lockForUpdate()->firstOrFail();
            abort_unless(AccessResolver::noteAllows(User::query()->findOrFail($actorId), $note, 'write'), 403);
            abort_if($note->edit_locked || $note->password_locked, 423, 'Nota bloqueada.');
            $revision = NoteRevision::query()->whereKey($revision->getKey())->lockForUpdate()->firstOrFail();
            abort_if($revision->vault_id !== $note->vault_id || $revision->note_id !== $note->getKey() || $revision->actor_id !== $actorId, 503, 'Escopo divergente.');

            if ($revision->status === 'committed' && $note->revision_id === $revision->getKey()) {
                abort_if($note->trashed() || $note->version !== $revision->version, 409, 'Estado posterior; recarregue a nota.');
                $this->readRevision($revision);

                return $note;
            }
            abort_if($revision->status !== 'prepared', 409, 'Operacao nao pode ser publicada.');
            abort_if($revision->actor_id === null || $revision->authorization_epoch === null
                || (int) $locked->authorization_epoch !== $revision->authorization_epoch, 409, 'Autorizacao alterada; revisao requer resolucao.');
            abort_if($note->trashed() || $note->version !== $revision->base_version, 409, 'Estado divergente.');
            abort_unless($revision->version === $revision->base_version + 1, 503, 'Sequencia de revisao invalida.');
            if ($revision->operation === 'create') {
                abort_unless($note->version === 0 && $note->revision_id === null, 503, 'Criacao ambigua.');
            } elseif ($revision->operation === 'update') {
                abort_if($note->revision_id === null, 503, 'Revisao anterior ausente.');
                $this->read($note);
            } else {
                abort(503, 'Operacao de journal desconhecida.');
            }

            $owner = User::query()->lockForUpdate()->findOrFail($locked->owner_id);
            $bytes = ($note->original_size ?? 0) + strlen($body ?? '');
            $this->quota->ensureCapacity($owner, $bytes);
            $disk = new DurableMarkdown;
            try {
                if ($body !== null) {
                    abort_unless(hash_equals($revision->sha256, hash('sha256', $body)), 409);
                    $disk->publish($revision->storagePath(), $body, $revision->sha256);
                }
                $disk->verifyDurable($revision->storagePath(), $revision->sha256);
                if ($note->original_sha256 !== null) {
                    $disk->verifiedOriginal($note->originalPath(), $note->original_sha256, $note->original_size);
                }
            } catch (Throwable $error) {
                abort(503, 'Gravacao nao confirmada; reconciliacao necessaria.');
            }
            if ($body !== null) {
                $this->checkpoint('after_file_write');
                $this->checkpoint('before_commit');
            }

            $revision->status = 'committed';
            $revision->save();
            $note->title = $revision->title;
            $note->version = $revision->version;
            $note->revision_id = $revision->getKey();
            $note->save();
            // Atualiza consumo de cota do titular após confirmação da gravação.
            $this->quota->recordUsage($owner, $bytes);

            return $note;
        });
    }

    /** Operador explícito, sem publicar conteúdo nem remover arquivos. */
    public function abortPrepared(NoteRevision $revision, string $reason): void
    {
        abort_unless(in_array($reason, self::ABORT_REASONS, true), 422, 'Motivo invalido.');
        $this->transact(function () use ($revision, $reason): void {
            Vault::query()->whereKey($revision->vault_id)->lockForUpdate()->firstOrFail();
            $note = Note::withTrashed()->whereKey($revision->note_id)->lockForUpdate()->firstOrFail();
            $revision = NoteRevision::query()->whereKey($revision->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($note->vault_id === $revision->vault_id, 503);
            if ($revision->status === 'aborted' && $revision->abort_reason === $reason) {
                return;
            }
            abort_unless($revision->status === 'prepared' && $note->revision_id !== $revision->getKey(), 409, 'Operacao nao pode ser abortada.');
            if ($note->revision_id !== null) {
                $this->read($note);
            } else {
                abort_unless($note->version === 0 && $revision->operation === 'create', 503);
            }
            $revision->status = 'aborted';
            $revision->abort_reason = $reason;
            $revision->save();
        });
    }

    public function read(Note $note): string
    {
        if ($note->revision_id === null) {
            abort_if($note->version === 0, 503, 'Criacao pendente de reconciliacao.');

            return $this->readFile($note->storagePath());
        }
        $revision = NoteRevision::query()->find($note->revision_id);
        abort_if($revision === null || $revision->note_id !== $note->getKey()
            || $revision->vault_id !== $note->vault_id || $revision->status !== 'committed'
            || $revision->version > $note->version, 503, 'Referencia de conteudo invalida.');

        return $this->readRevision($revision);
    }

    public function readRevision(NoteRevision $revision): string
    {
        $body = $this->readFile($revision->storagePath());
        abort_unless(hash_equals($revision->sha256, hash('sha256', $body)), 503, 'Hash Markdown divergente.');

        return $body;
    }

    public function archive(Note $note, int $version, bool $restore = false, ?User $actor = null): Note
    {
        return $this->transact(function () use ($note, $version, $restore, $actor): Note {
            $locked = JournalAuthorization::lock($note->vault_id, $actor?->getKey(), credentialEpoch: $actor?->credential_epoch, anyScope: true);
            $note = $locked->notes()->withTrashed()->whereKey($note->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(AccessResolver::noteAllows($actor, $note, $restore ? 'restore' : 'archive'), 403);
            abort_if($note->version !== $version || $note->version >= 2147483647 || $note->version === 0, 409, 'Versao desatualizada.');
            abort_if($this->hasPending($note), 409, 'Gravacao pendente de reconciliacao.');
            abort_if($restore ? ! $note->trashed() : $note->trashed(), 409, 'Estado de arquivamento divergente.');
            $this->read($note);
            if ($restore) {
                abort_if(TrashRetention::expired($note->deleted_at), 410, 'Prazo de restauração encerrado.');
                abort_if($note->trash_batch !== null, 409, 'Restaure a pasta original.');
                abort_if($note->folder_id !== null && ! DB::table('folders')->where('vault_id', $note->vault_id)
                    ->where('id', $note->folder_id)->whereNull('archived_at')->exists(), 409, 'Restaure a pasta antes da nota.');
                $note->restore();
            } else {
                $note->delete();
            }
            $note->version++;
            $note->save();

            return $note;
        });
    }

    public function hasPending(Note $note): bool
    {
        return NoteRevision::query()->where('note_id', $note->getKey())
            ->where('status', 'prepared')->exists();
    }

    private function readFile(string $path): string
    {
        try {
            return (new DurableMarkdown)->read($path);
        } catch (Throwable $error) {
            abort(503, 'Nao foi possivel ler o Markdown privado.');
        }
    }

    private function transact(Closure $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (PDOException $error) {
            // QueryException inclui SQL/bindings: nunca propagar título/hash
            // ou detalhes privados em log. Commit incerto não é revertido por
            // compensação de filesystem; reexecutar com chave ou reconciliar.
            $state = (string) $error->getCode();
            Log::warning('journal_transaction_unconfirmed', [
                'sqlstate' => preg_match('/\A[0-9A-Z]{5}\z/', $state) === 1 ? $state : 'unknown',
            ]);
            abort(503, 'Transacao nao confirmada; preserve o rascunho e verifique o journal.');
        }
    }

    private function checkpoint(string $name): void
    {
        if ($this->checkpoint !== null) {
            ($this->checkpoint)($name);
        }
    }
}
