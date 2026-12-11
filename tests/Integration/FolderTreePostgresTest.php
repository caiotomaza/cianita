<?php

namespace Tests\Integration;

use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\FolderNames;
use App\Services\Notes\FolderService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FolderTreePostgresTest extends TestCase
{
    public function test_two_connections_serialize_tree_writes_and_database_rejects_invalid_edges(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['owner_id' => $owner->id, 'name' => 'Árvore']);
        $other = Vault::query()->create(['owner_id' => $owner->id, 'name' => 'Outra árvore']);
        $service = app(FolderService::class);
        $a = $service->create($owner, $vault->id, ['name' => 'A', 'parent_id' => null, 'tree_version' => 0]);
        $b = $service->create($owner, $vault->id, ['name' => 'B', 'parent_id' => null, 'tree_version' => 1]);
        $foreign = $service->create($owner, $other->id, ['name' => 'A', 'parent_id' => null, 'tree_version' => 0]);
        config(['database.connections.tree_writer' => config('database.connections.pgsql')]);
        $writer = DB::connection('tree_writer');
        try {
            $writer->beginTransaction();
            $writer->table('folders')->where('id', $a->id)->update(['parent_id' => $b->id]);
            DB::statement("SET lock_timeout = '250ms'");
            try {
                DB::table('folders')->where('id', $b->id)->update(['parent_id' => $a->id]);
                $this->fail('Mutação não serializada.');
            } catch (QueryException $error) {
                $this->assertSame('55P03', (string) $error->getCode());
            } finally {
                DB::statement('RESET lock_timeout');
            }
            $writer->commit();
            foreach ([
                [fn () => DB::table('folders')->where('id', $b->id)->update(['parent_id' => $a->id]), '23514'],
                [fn () => DB::table('folders')->where('id', $a->id)->update(['parent_id' => $foreign->id]), '23503'],
                [fn () => DB::table('folders')->insert(['vault_id' => $vault->id, 'name' => 'b', 'name_key' => FolderNames::key('b'), 'version' => 1]), '23505'],
            ] as [$mutation, $state]) {
                try {
                    DB::transaction(function () use ($mutation): void {
                        $mutation();
                        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
                    });
                    $this->fail('Mutação inconsistente aceita.');
                } catch (QueryException $error) {
                    $this->assertSame($state, (string) $error->getCode());
                }
            }
            $this->assertDatabaseHas('folders', ['id' => $a->id, 'parent_id' => $b->id]);
            $this->assertDatabaseHas('folders', ['id' => $b->id, 'parent_id' => null]);
        } finally {
            if ($writer->transactionLevel() > 0) {
                $writer->rollBack();
            }
            DB::disconnect('tree_writer');
            DB::transaction(function () use ($a, $b, $foreign, $vault, $other, $owner): void {
                DB::table('folders')->where('id', $a->id)->delete();
                DB::table('folders')->whereIn('id', [$b->id, $foreign->id])->delete();
                DB::table('vaults')->whereIn('id', [$vault->id, $other->id])->delete();
                DB::table('personal_spaces')->where('user_id', $owner->id)->delete();
                DB::table('users')->where('id', $owner->id)->delete();
            });
        }
    }
}
