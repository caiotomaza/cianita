<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Não reparar dados ambíguos implicitamente. A transação PostgreSQL
        // reverte DDL e dados caso algum invariante não seja satisfeito.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE notes, note_revisions IN ACCESS EXCLUSIVE MODE');
        }
        if (DB::table('note_revisions as r')->join('notes as n', 'n.id', '=', 'r.note_id')
            ->whereColumn('r.vault_id', '!=', 'n.vault_id')->exists()
            || DB::table('notes as n')->join('note_revisions as r', 'r.id', '=', 'n.revision_id')
                ->where(fn ($q) => $q->whereColumn('n.id', '!=', 'r.note_id')
                    ->orWhereColumn('n.vault_id', '!=', 'r.vault_id')
                    ->orWhere('r.status', '!=', 'committed'))->exists()
            || DB::table('note_revisions')->whereNotIn('status', ['prepared', 'committed'])->exists()) {
            throw new RuntimeException('Journal existente divergente; preservar e investigar antes de migrar.');
        }

        Schema::table('note_revisions', function (Blueprint $table): void {
            // NULL somente para autoria histórica desconhecida.
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->uuid('request_id')->nullable();
            $table->string('abort_reason', 32)->nullable();
            $table->unique(['vault_id', 'actor_id', 'request_id'], 'journal_request_unique');
        });

        // SQLite é somente harness de testes de aplicação; o runtime exige PG.
        DB::statement("CREATE UNIQUE INDEX journal_one_prepared ON note_revisions (note_id) WHERE status = 'prepared'");
        DB::statement("CREATE UNIQUE INDEX journal_committed_version ON note_revisions (note_id, version) WHERE status = 'committed'");
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE notes ADD CONSTRAINT journal_note_scope_unique UNIQUE (id, vault_id)');
            DB::statement('ALTER TABLE note_revisions ADD CONSTRAINT journal_revision_scope_unique UNIQUE (id, note_id, vault_id)');
            DB::statement('ALTER TABLE note_revisions ADD CONSTRAINT journal_note_scope_fk FOREIGN KEY (note_id, vault_id) REFERENCES notes (id, vault_id) ON DELETE RESTRICT');
            DB::statement('ALTER TABLE notes ADD CONSTRAINT journal_pointer_scope_fk FOREIGN KEY (revision_id, id, vault_id) REFERENCES note_revisions (id, note_id, vault_id) ON DELETE RESTRICT');
            DB::statement('ALTER TABLE notes ADD CONSTRAINT journal_note_version_check CHECK (version >= 0)');
            DB::statement("ALTER TABLE note_revisions ADD CONSTRAINT journal_transition_check CHECK (base_version >= 0 AND version::bigint = base_version::bigint + 1 AND ((operation = 'create' AND base_version = 0) OR (operation = 'update' AND base_version >= 1)) AND sha256 ~ '^[0-9a-f]{64}$' AND ((status IN ('prepared', 'committed') AND abort_reason IS NULL) OR (status = 'aborted' AND abort_reason IS NOT NULL AND abort_reason IN ('operator_discard', 'actor_revoked', 'missing_content', 'unknown_actor', 'divergent_content'))) AND (request_id IS NULL OR actor_id IS NOT NULL))");
        }
    }

    public function down(): void
    {
        // A reversão de schema perderia autoria e evidência de abortos.
        throw new RuntimeException('Reversao requer restauracao pareada em ambiente novo; nao descartar journal.');
    }
};
