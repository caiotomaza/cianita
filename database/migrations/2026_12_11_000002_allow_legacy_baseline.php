<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Somente DDL: não materializar dados legados durante migrate.
        DB::statement('ALTER TABLE note_revisions DROP CONSTRAINT journal_transition_check');
        DB::statement("ALTER TABLE note_revisions ADD CONSTRAINT journal_transition_check CHECK (((base_version >= 0 AND version::bigint = base_version::bigint + 1 AND ((operation = 'create' AND base_version = 0) OR (operation = 'update' AND base_version >= 1)) AND sha256 ~ '^[0-9a-f]{64}$' AND ((status IN ('prepared', 'committed') AND abort_reason IS NULL) OR (status = 'aborted' AND abort_reason IS NOT NULL AND abort_reason IN ('operator_discard', 'actor_revoked', 'missing_content', 'unknown_actor', 'divergent_content'))) AND ((actor_id IS NULL AND authorization_epoch IS NULL AND request_id IS NULL) OR (actor_id IS NOT NULL AND authorization_epoch IS NOT NULL AND authorization_epoch >= 0))) AND operation IN ('create', 'update')) OR (operation = 'baseline' AND base_version = version AND version >= 1 AND status = 'committed' AND sha256 ~ '^[0-9a-f]{64}$' AND actor_id IS NULL AND authorization_epoch IS NULL AND request_id IS NULL AND abort_reason IS NULL))");
    }

    public function down(): void
    {
        throw new RuntimeException('Reversao exige restauracao pareada; nao apagar baselines.');
    }
};
