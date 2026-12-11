<?php

namespace App\Services\Notes;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Models\Vault;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Somente console do operador confiável, sob exclusividade e plano autenticado. */
final class LegacyMigrationService
{
    public function __construct(private readonly ?Closure $checkpoint = null) {}

    public function apply(array $candidates): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! array_is_list($candidates)) {
            throw new RuntimeException('Ambiente ou plano invalido.');
        }

        DB::transaction(function () use ($candidates): void {
            // Bloqueia escritores SQL cooperantes, inclusive alterações de ACL,
            // durante toda a cópia e publicação. NOWAIT evita espera indefinida.
            DB::statement('LOCK TABLE vaults, users, vault_user, notes, note_revisions IN SHARE ROW EXCLUSIVE MODE NOWAIT');
            $disk = new DurableMarkdown;
            $seen = [];
            foreach ($candidates as $item) {
                $id = $item['note_id'];
                $revisionId = $item['revision_id'];
                $path = JournalInspection::revisionPath($item['vault_id'], $id, $revisionId);
                if (isset($seen[$id]) || ! is_int($item['version']) || $item['version'] < 1
                    || $item['version'] >= 2147483647 || ! is_bool($item['archived'])
                    || ! is_int($item['epoch']) || ! is_int($item['size']) || $item['size'] < 0
                    || preg_match('/\\A[0-9a-f]{64}\\z/', $item['sha256']) !== 1
                    || preg_match('/\\A[0-9a-f]{64}\\z/', $item['metadata_sha256']) !== 1) {
                    throw new RuntimeException('Candidato invalido.');
                }
                $seen[$id] = true;
                $vault = Vault::query()->whereKey($item['vault_id'])->lockForUpdate()->firstOrFail();
                $note = Note::withTrashed()->where('vault_id', $vault->getKey())->whereKey($id)->lockForUpdate()->firstOrFail();
                if ((int) $vault->authorization_epoch !== $item['epoch'] || $note->version !== $item['version']
                    || $note->trashed() !== $item['archived']
                    || ($note->revision_id !== null && $note->revision_id !== $revisionId)) {
                    throw new RuntimeException('Estado ou autorizacao divergente.');
                }
                $metadata = DB::selectOne("SELECT row_to_json(json_populate_record(n,json_build_object('revision_id',NULL)))::text AS value FROM notes n WHERE id = ?", [$id]);
                if (! hash_equals($item['metadata_sha256'], hash('sha256', $metadata->value))) {
                    throw new RuntimeException('Metadados divergentes.');
                }
                $body = $disk->read($note->storagePath());
                if (strlen($body) !== $item['size'] || ! hash_equals($item['sha256'], hash('sha256', $body))) {
                    throw new RuntimeException('Markdown legado divergente.');
                }
                $revisions = NoteRevision::query()->where('note_id', $id)->lockForUpdate()->get();
                if ($note->revision_id === $revisionId) {
                    $revision = $revisions->sole();
                    if ($revision->getKey() !== $revisionId || $revision->vault_id !== $note->vault_id
                        || $revision->operation !== 'baseline' || $revision->status !== 'committed'
                        || $revision->version !== $note->version || $revision->base_version !== $note->version
                        || $revision->title !== $note->title || $revision->actor_id !== null
                        || $revision->authorization_epoch !== null || $revision->request_id !== null
                        || $revision->abort_reason !== null || ! hash_equals($item['sha256'], $revision->sha256)) {
                        throw new RuntimeException('Baseline existente divergente.');
                    }
                    $disk->verifyDurable($path, $item['sha256']);

                    continue;
                }
                if ($revisions->isNotEmpty() || NoteRevision::query()->whereKey($revisionId)->exists()) {
                    throw new RuntimeException('Historico ambiguo.');
                }
                $disk->publish($path, $body, $item['sha256']);
                $disk->verifyDurable($path, $item['sha256']);
                if ($this->checkpoint !== null) {
                    ($this->checkpoint)('after_copy');
                }
                NoteRevision::query()->create([
                    'id' => $revisionId,
                    'note_id' => $id,
                    'vault_id' => $note->vault_id,
                    'operation' => 'baseline',
                    'base_version' => $note->version,
                    'version' => $note->version,
                    'title' => $note->title,
                    'sha256' => $item['sha256'],
                    'status' => 'committed',
                ]);
                // Query builder intencional: preservar updated_at e deleted_at.
                if (DB::table('notes')->where('id', $id)->where('vault_id', $note->vault_id)
                    ->where('version', $note->version)->whereNull('revision_id')
                    ->update(['revision_id' => $revisionId]) !== 1) {
                    throw new RuntimeException('Publicacao concorrente.');
                }
            }
            if ($this->checkpoint !== null) {
                ($this->checkpoint)('before_commit');
            }
        });
    }
}
