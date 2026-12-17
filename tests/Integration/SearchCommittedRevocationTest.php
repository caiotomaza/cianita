<?php

namespace Tests\Integration;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use App\Support\Experimental\Search\PostgresSearchCandidate;
use App\Support\Experimental\Search\SearchProjectionCandidate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Duas conexões, sem transação de RefreshDatabase; somente runner descartável. */
class SearchCommittedRevocationTest extends TestCase
{
    public function test_committed_membership_removal_is_visible_on_next_search_statement(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(0, DB::connection()->transactionLevel());
        Storage::fake('local');
        $storage = new NoteWriteService(new StorageQuotaService());
        [$owner, $actor, $vault, $note] = DB::transaction(function () use ($storage): array {
            $owner = User::factory()->create();
            $actor = User::factory()->create();
            $vault = Vault::query()->create(['name' => 'Fixture revogação', 'owner_id' => $owner->id]);
            $vault->members()->attach($actor->id, ['role' => 'viewer']);
            $note = $storage->write($vault, null, 'Café revogação', 'Café sintético', null, $owner);

            return [$owner, $actor, $vault, $note];
        });
        $revision = $note->revision;
        $projection = SearchProjectionCandidate::build($note, $revision, $storage->read($note));
        $this->assertNotNull($projection);
        config(['database.connections.search_reader' => config('database.connections.pgsql')]);
        $reader = DB::connection('search_reader')->getPdo();
        try {
            $this->assertNotSame(DB::connection()->getPdo(), $reader);
            $reader->beginTransaction();
            $reader->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $search = new PostgresSearchCandidate($reader);
            $search->install();
            $search->rebuild([$projection]);
            $this->assertSame(1, $search->search($actor->id, [$vault->id], 'cafe')['total']);
            $this->assertSame(['Café revogação'], $search->suggest($actor->id, [$vault->id], 'cafe'));
            DB::transaction(fn () => $vault->members()->detach($actor->id));
            $this->assertSame(0, DB::connection()->transactionLevel());
            $this->assertSame(['total' => 0, 'hits' => []], $search->search($actor->id, [$vault->id], 'cafe'));
            $this->assertSame([], $search->suggest($actor->id, [$vault->id], 'cafe'));
            $this->assertSame(1, (int) $reader->query('SELECT count(*) FROM pg_temp.cianita_search_candidate')->fetchColumn());
            $this->assertSame($revision->sha256, hash('sha256', $storage->read($note)));
        } finally {
            if ($reader->inTransaction()) {
                $reader->rollBack();
            }
            DB::disconnect('search_reader');
            // Exclusivamente fixtures deste teste no banco descartável, nunca no app.
            DB::transaction(function () use ($owner, $actor, $vault, $note, $revision): void {
                DB::table('notes')->where('id', $note->id)->where('vault_id', $vault->id)->update(['revision_id' => null]);
                DB::table('note_revisions')->where('id', $revision->id)->where('note_id', $note->id)->where('vault_id', $vault->id)->delete();
                Note::query()->whereKey($note->id)->where('vault_id', $vault->id)->forceDelete();
                DB::table('vault_user')->where('vault_id', $vault->id)->where('user_id', $actor->id)->delete();
                DB::table('vaults')->where('id', $vault->id)->where('owner_id', $owner->id)->delete();
                DB::table('personal_spaces')->whereIn('user_id', [$owner->id, $actor->id])->delete();
                DB::table('users')->whereIn('id', [$owner->id, $actor->id])->delete();
            });
        }
    }
}
