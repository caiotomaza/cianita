<?php

namespace App\Console\Commands;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Services\Notes\DurableMarkdown;
use App\Services\Notes\JournalInspection;
use App\Services\Notes\NoteWriteService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class ReconcileNotesCommand extends Command
{
    protected $signature = 'notes:reconcile
        {--apply : Publica somente revisoes preparadas verificadas e reautorizadas}
        {--abort= : UUID exato de uma pendencia a abortar, sem remover dados}
        {--reason= : Motivo enumerado do aborto supervisionado}';

    protected $description = 'Inventaria notas, revisoes e pendencias sem excluir arquivos';

    public function handle(NoteWriteService $storage): int
    {
        $abort = $this->option('abort');
        $reason = $this->option('reason');
        if (($abort === null) !== ($reason === null) || ($abort !== null && ($this->option('apply')
            || ! Str::isUuid($abort) || ! in_array($reason, NoteWriteService::ABORT_REASONS, true)))) {
            $this->error('Resolucao requer UUID e motivo valido, sem combinar com --apply.');

            return self::FAILURE;
        }
        if ($abort !== null) {
            try {
                $storage->abortPrepared(NoteRevision::query()->findOrFail($abort), $reason);
                $this->info('Aborto supervisionado registrado; nenhum objeto removido.');
            } catch (Throwable $error) {
                $this->error('Aborto recusado; preservar evidencia.');

                return self::FAILURE;
            }
        }
        $counts = ['current_verified' => 0, 'historical_verified' => 0, 'legacy_verified' => 0,
            'prepared' => 0, 'aborted' => 0, 'published' => 0, 'unresolved' => 0];
        NoteRevision::query()->orderBy('id')->chunk(100, function ($revisions) use ($storage, &$counts): void {
            foreach ($revisions as $revision) {
                try {
                    $note = Note::withTrashed()->findOrFail($revision->note_id);
                    if ($note->vault_id !== $revision->vault_id) {
                        throw new \RuntimeException('Escopo invalido.');
                    }
                    if ($revision->status === 'aborted') {
                        if ($note->revision_id === $revision->getKey() || ! in_array($revision->abort_reason, NoteWriteService::ABORT_REASONS, true)) {
                            throw new \RuntimeException('Aborto invalido.');
                        }
                        $counts['aborted']++;

                        continue;
                    }
                    if ($revision->status === 'prepared') {
                        $counts['prepared']++;
                        if ($this->option('apply')) {
                            $storage->finalize($revision);
                            $counts['published']++;
                        } else {
                            $storage->readRevision($revision);
                            $counts['unresolved']++;
                        }

                        continue;
                    }
                    if ($revision->operation === 'baseline') {
                        if ($revision->status !== 'committed' || $revision->actor_id !== null
                            || $revision->authorization_epoch !== null || $revision->request_id !== null
                            || $revision->abort_reason !== null
                            || NoteRevision::query()->where('note_id', $note->id)->where('operation', 'baseline')->count() !== 1
                            || NoteRevision::query()->where('note_id', $note->id)->where('status', 'committed')
                                ->where('version', '<', $revision->version)->exists()
                            || ! hash_equals($revision->sha256, hash('sha256', (new DurableMarkdown)->read($note->storagePath())))) {
                            throw new \RuntimeException('Baseline ou original legado divergente.');
                        }
                    }
                    $body = $storage->readRevision($revision);
                    $state = JournalInspection::inspect(
                        ['id' => $note->id, 'vault_id' => $note->vault_id, 'version' => $note->version,
                            'archived' => $note->trashed(), 'revision_id' => $note->revision_id],
                        $revision->only(['id', 'note_id', 'vault_id', 'version', 'base_version', 'operation', 'status', 'sha256']),
                        hash('sha256', $body),
                    );
                    if (! in_array($state, ['current_verified', 'historical_verified'], true)) {
                        throw new \RuntimeException('Historico invalido.');
                    }
                    $counts[$state]++;
                } catch (Throwable $error) {
                    $counts['unresolved']++;
                }
            }
        });

        Note::withTrashed()->orderBy('id')->chunk(100, function ($notes) use ($storage, &$counts): void {
            foreach ($notes as $note) {
                try {
                    $latest = NoteRevision::query()->where('note_id', $note->id)->where('status', 'committed')->orderByDesc('version')->first();
                    if ($note->version === 0 && $note->revision_id === null && $latest === null
                        && ! $note->trashed() && ! $storage->hasPending($note)
                        && NoteRevision::query()->where('note_id', $note->id)->where('status', 'aborted')->exists()) {
                        continue; // Criacao abortada: tombstone invisivel, nao arquivo legado.
                    }
                    if ($note->revision_id !== $latest?->getKey()) {
                        throw new \RuntimeException('Ponteiro divergente.');
                    }
                    $storage->read($note);
                    if ($note->revision_id === null) {
                        $counts['legacy_verified']++;
                    }
                } catch (Throwable $error) {
                    $counts['unresolved']++;
                }
            }
        });
        foreach ($counts as $state => $count) {
            $this->line($state.': '.$count);
        }
        $this->info('Nenhum arquivo removido; auditoria de objetos opacos pelo backup pareado.');

        return $counts['unresolved'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
