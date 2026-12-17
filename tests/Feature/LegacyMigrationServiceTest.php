<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteRevision;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\LegacyMigrationService;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class LegacyMigrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function legacy(bool $archived = false, int $version = 17): array
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Invariantes de migração exigem PostgreSQL.');
        }
        Storage::fake('local');
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Sintetico', 'owner_id' => $owner->id]);
        $id = (string) Str::uuid();
        DB::table('notes')->insert([
            'id' => $id,
            'vault_id' => $vault->id,
            'title' => 'Título sintético',
            'version' => $version,
            'created_at' => '2024-01-01 01:02:03',
            'updated_at' => '2024-02-01 01:02:03',
            'deleted_at' => $archived ? '2024-03-01 01:02:03' : null,
        ]);
        $note = Note::withTrashed()->findOrFail($id);
        $body = "# Ação\r\ncafé 🧪\r\n";
        Storage::disk('local')->put($note->storagePath(), $body);
        $metadata = DB::selectOne('SELECT row_to_json(n)::text AS value FROM notes n WHERE id = ?', [$id])->value;
        $item = [
            'note_id' => $id,
            'vault_id' => $vault->id,
            'version' => $version,
            'archived' => $archived,
            'revision_id' => (string) Str::uuid(),
            'sha256' => hash('sha256', $body),
            'size' => strlen($body),
            'metadata_sha256' => hash('sha256', $metadata),
            'epoch' => (int) $vault->fresh()->authorization_epoch,
        ];

        return [$note, $item, $metadata, $body];
    }

    public function test_archived_high_version_preserves_metadata_and_original(): void
    {
        [$note, $item, $metadata, $body] = $this->legacy(true, 2147483646);
        $service = new LegacyMigrationService;
        $service->apply([$item]);
        $service->apply([$item]);
        $current = Note::withTrashed()->findOrFail($note->id);
        $this->assertSame($item['revision_id'], $current->revision_id);
        $this->assertSame(2147483646, $current->version);
        $this->assertTrue($current->trashed());
        $this->assertSame($body, (new NoteWriteService(new StorageQuotaService()))->read($current));
        $this->assertSame($body, Storage::disk('local')->get($note->storagePath()));
        $actual = DB::selectOne("SELECT row_to_json(json_populate_record(n,json_build_object('revision_id',NULL)))::text AS value FROM notes n WHERE id = ?", [$note->id])->value;
        $this->assertSame($metadata, $actual);
        $revision = NoteRevision::findOrFail($item['revision_id']);
        $this->assertSame('baseline', $revision->operation);
        $this->assertNull($revision->actor_id);
        $this->assertDatabaseCount('note_revisions', 1);
        $this->artisan('notes:reconcile')->assertExitCode(0);
    }

    public function test_copy_failure_rolls_back_pointer_and_can_resume(): void
    {
        [$note, $item, , $body] = $this->legacy();
        try {
            (new LegacyMigrationService(function (string $point): void {
                if ($point === 'after_copy') {
                    throw new RuntimeException('Falha sintética.');
                }
            }))->apply([$item]);
            $this->fail('Falha deveria interromper publicação.');
        } catch (RuntimeException $error) {
            $this->assertSame('Falha sintética.', $error->getMessage());
        }
        $this->assertNull($note->fresh()->revision_id);
        $this->assertDatabaseCount('note_revisions', 0);
        $this->assertSame($body, Storage::disk('local')->get($note->storagePath()));
        (new LegacyMigrationService)->apply([$item]);
        $this->assertSame($item['revision_id'], $note->fresh()->revision_id);
    }

    public function test_epoch_change_rejects_publication(): void
    {
        [$note, $item, , $body] = $this->legacy();
        $viewer = User::factory()->create();
        DB::table('vault_user')->insert(['vault_id' => $note->vault_id, 'user_id' => $viewer->id, 'role' => 'viewer']);
        $item['epoch'] = (int) Vault::findOrFail($note->vault_id)->authorization_epoch;
        DB::table('vault_user')->where('vault_id', $note->vault_id)->where('user_id', $viewer->id)->delete();
        $this->expectException(RuntimeException::class);
        try {
            (new LegacyMigrationService)->apply([$item]);
        } finally {
            $this->assertNull($note->fresh()->revision_id);
            $this->assertSame($body, Storage::disk('local')->get($note->storagePath()));
        }
    }

    public function test_concurrent_writer_lock_refuses_publication_without_waiting(): void
    {
        [$note, $item, , $body] = $this->legacy();
        config(['database.connections.legacy_concurrent' => config('database.connections.pgsql')]);
        $connection = DB::connection('legacy_concurrent');
        try {
            $connection->beginTransaction();
            $connection->statement('LOCK TABLE notes IN ROW EXCLUSIVE MODE NOWAIT');
            try {
                (new LegacyMigrationService)->apply([$item]);
                $this->fail('Lock concorrente deveria bloquear migração.');
            } catch (QueryException $error) {
                $this->assertSame('55P03', (string) $error->getCode());
            }
            $this->assertNull($note->fresh()->revision_id);
            $this->assertSame($body, Storage::disk('local')->get($note->storagePath()));
        } finally {
            $connection->rollBack();
            DB::purge('legacy_concurrent');
        }
    }

    public function test_version_zero_cannot_be_migrated(): void
    {
        [$note, $item, , $body] = $this->legacy(false, 0);
        $this->expectException(RuntimeException::class);
        try {
            (new LegacyMigrationService)->apply([$item]);
        } finally {
            $this->assertNull($note->fresh()->revision_id);
            $this->assertSame($body, Storage::disk('local')->get($note->storagePath()));
        }
    }

    public function test_hash_divergence_refuses_baseline(): void
    {
        [$note, $item] = $this->legacy();
        Storage::disk('local')->put($note->storagePath(), 'divergente');
        $this->expectException(RuntimeException::class);
        try {
            (new LegacyMigrationService)->apply([$item]);
        } finally {
            $this->assertNull($note->fresh()->revision_id);
            $this->assertSame('divergente', Storage::disk('local')->get($note->storagePath()));
        }
    }
}
