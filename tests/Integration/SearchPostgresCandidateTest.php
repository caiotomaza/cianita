<?php

namespace Tests\Integration;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use App\Support\Experimental\Search\PostgresSearchCandidate;
use App\Support\Experimental\Search\SearchProjectionCandidate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SearchPostgresCandidateTest extends TestCase
{
    use RefreshDatabase;

    private PostgresSearchCandidate $search;

    private NoteWriteService $storage;

    protected function beforeRefreshingDatabase(): void
    {
        // migrate:fresh do harness remove tabelas/triggers, mas não funções PG.
        // Somente o banco sintético exato, nunca limpar função em runtime.
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        if (RefreshDatabaseState::$migrated) {
            return;
        }
        DB::statement('DROP FUNCTION IF EXISTS cianita_membership_epoch() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_owner_epoch() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_personal_space() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_group_validate() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_check_group(bigint) CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_tree_lock() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_tree_validate() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_acl_epoch() CASCADE');
        DB::statement('DROP FUNCTION IF EXISTS cianita_acl_serial() CASCADE');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('pgsql', DB::connection()->getDriverName(), 'PostgreSQL real obrigatório.');
        Storage::fake('local');
        $this->storage = new NoteWriteService(new StorageQuotaService());
        $this->search = new PostgresSearchCandidate(DB::connection()->getPdo());
        $this->search->install();
    }

    private function vault(User $owner): Vault
    {
        return Vault::query()->create(['name' => 'Fixture', 'owner_id' => $owner->id]);
    }

    private function projection(Note $note): array
    {
        $note = $note->fresh();
        $body = $this->storage->read($note);
        $result = SearchProjectionCandidate::build($note, $note->revision, $body);
        $this->assertNotNull($result);

        return $result;
    }

    public function test_real_fts_ranking_pagination_counts_and_autocomplete_are_scoped(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $own = $this->vault($actor);
        $shared = $this->vault($other);
        $private = $this->vault($other);
        $shared->members()->attach($actor->id, ['role' => 'viewer']);
        $private->members()->attach($actor->id, ['role' => 'manager']);
        $a = $this->storage->write($own, null, 'Café alpha', 'Texto sintético', null, $actor);
        $b = $this->storage->write($shared, null, 'Revisão beta', "---\narea: Operações\n---\nCafé #revisão", null, $other);
        $c = $this->storage->write($private, null, 'Café SEGREDO', 'Café SENTINELA_PRIVADA', null, $other);
        $this->search->rebuild([$this->projection($a), $this->projection($b), $this->projection($c)]);
        $scope = [$private->id, $own->id, $shared->id];
        $result = $this->search->search($actor->id, $scope, 'CAFÉ', 0, 1);
        $this->assertSame(2, $result['total']);
        $this->assertSame($a->id, $result['hits'][0]['id']);
        $next = $this->search->search($actor->id, $scope, 'cafe', 1, 1);
        $this->assertSame($b->id, $next['hits'][0]['id']);
        $this->assertSame(['total' => 2, 'hits' => []], $this->search->search($actor->id, $scope, 'cafe', 2, 1));
        $this->assertSame($b->id, $this->search->search($actor->id, $scope, 'operacoes')['hits'][0]['id']);
        $this->assertSame($b->id, $this->search->search($actor->id, $scope, 'revisão')['hits'][0]['id']);
        $this->assertSame(['Café alpha'], $this->search->suggest($actor->id, $scope, 'CAFE'));
        $this->assertSame(['total' => 0, 'hits' => []], $this->search->search($actor->id, [$private->id], 'cafe'));
        $this->assertSame([], $this->search->suggest($actor->id, [$private->id], 'cafe'));
        $this->assertNull($this->search->search($actor->id, $scope, "cafe' OR 1=1"));
        $this->assertNull($this->search->search($actor->id, ['1'], 'cafe'));
        $this->assertNull($this->search->search($actor->id, $scope, 'cafe', 0, 21));
        $this->assertStringNotContainsString('SENTINELA_PRIVADA', json_encode([$result, $next], JSON_THROW_ON_ERROR));
        $this->assertArrayNotHasKey('path', $result['hits'][0]);
        $this->assertSame(['total' => 0, 'hits' => []], $this->search->search($actor->id, $scope, 'sentinela'));
        $shared->members()->detach($actor->id);
        $this->assertSame(['total' => 0, 'hits' => []], $this->search->search($actor->id, [$shared->id], 'cafe'));
        $this->assertSame([], $this->search->suggest($actor->id, [$shared->id], 'revisao'));
        $this->assertSame(3, (int) DB::selectOne('SELECT count(*) AS total FROM pg_temp.cianita_search_candidate')->total);
    }

    public function test_stale_version_archive_restore_and_rebuild_preserve_original(): void
    {
        $actor = User::factory()->create();
        $vault = $this->vault($actor);
        $note = $this->storage->write($vault, null, 'Café inicial', 'Café original', null, $actor);
        $old = $note->revision;
        $oldProjection = $this->projection($note);
        $this->search->rebuild([$oldProjection]);
        $this->assertSame(1, $this->search->search($actor->id, [$vault->id], 'cafe')['total']);
        $note = $this->storage->write($vault, $note, 'Chá novo', 'Chá atual', 1, $actor);
        $this->assertSame(0, $this->search->search($actor->id, [$vault->id], 'cafe')['total']);
        $this->assertSame([], $this->search->suggest($actor->id, [$vault->id], 'cafe'));
        $current = $this->projection($note);
        $this->search->rebuild([$current]);
        $this->assertSame(1, $this->search->search($actor->id, [$vault->id], 'chá')['total']);
        DB::update('UPDATE pg_temp.cianita_search_candidate SET sha256 = ? WHERE id = ?', [str_repeat('b', 64), $note->id]);
        $this->assertSame(['total' => 0, 'hits' => []], $this->search->search($actor->id, [$vault->id], 'cha'));
        $this->assertSame([], $this->search->suggest($actor->id, [$vault->id], 'cha'));
        $this->search->rebuild([$current]);
        try {
            $this->search->rebuild([$current, $current]);
            $this->fail('Reconstrução duplicada deveria falhar.');
        } catch (RuntimeException) {
            $this->assertSame(1, $this->search->search($actor->id, [$vault->id], 'cha')['total']);
        }
        $note = $this->storage->archive($note, 2, false, $actor);
        $this->assertSame(0, $this->search->search($actor->id, [$vault->id], 'cha')['total']);
        $note = $this->storage->archive($note, 3, true, $actor);
        $this->assertSame(0, $this->search->search($actor->id, [$vault->id], 'cha')['total']);
        $this->search->rebuild([$this->projection($note)]);
        $this->assertSame(4, $this->search->search($actor->id, [$vault->id], 'cha')['hits'][0]['version']);
        $this->assertSame($old->sha256, hash('sha256', Storage::disk('local')->get($old->storagePath())));
        $this->assertSame('Chá atual', $this->storage->read($note));
        $this->search->rebuild([]);
        $this->assertSame(0, $this->search->search($actor->id, [$vault->id], 'cha')['total']);
        $this->search->rebuild([$this->projection($note)]);
        $this->assertSame(1, $this->search->search($actor->id, [$vault->id], 'cha')['total']);
    }

    public function test_explain_and_measured_search_on_synthetic_corpus(): void
    {
        $actor = User::factory()->create();
        $vault = $this->vault($actor);
        $other = User::factory()->create();
        $private = $this->vault($other);
        $rows = [];
        for ($i = 0; $i < 80; $i++) {
            $note = $this->storage->write($i < 40 ? $vault : $private, null, 'Fixture '.$i, 'Café operações sintéticas', null, $i < 40 ? $actor : $other);
            $rows[] = $this->projection($note);
        }
        $this->search->rebuild($rows);
        $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE schemaname LIKE 'pg_temp_%' AND tablename = 'cianita_search_candidate'");
        $this->assertContains('cianita_search_vector', array_column($indexes, 'indexname'));
        $this->assertContains('cianita_search_scope', array_column($indexes, 'indexname'));
        $plan = $this->search->explain($actor->id, [$vault->id, $private->id], 'operacoes');
        $json = json_decode($plan[0]['QUERY PLAN'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('Plan', $json[0]);
        $samples = [];
        for ($i = 0; $i < 10; $i++) {
            $start = hrtime(true);
            $result = $this->search->search($actor->id, [$vault->id, $private->id], 'operacoes');
            $samples[] = (hrtime(true) - $start) / 1000000;
            $this->assertSame(40, $result['total']);
            $this->assertCount(20, $result['hits']);
        }
        sort($samples);
        fwrite(STDOUT, sprintf("\nSEARCH-LAB corpus=80 visiveis=40 amostras=10 mediana_ms=%.3f max_ms=%.3f explain=JSON indices=GIN+Btree\n",
            ($samples[4] + $samples[5]) / 2, $samples[9]));
    }
}
