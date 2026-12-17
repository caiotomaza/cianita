<?php

namespace Tests\Integration;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Identity\GrantService;
use App\Services\Notes\FolderService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class GranularRevocationPostgresTest extends TestCase
{
    public function test_two_transactions_serialize_revocation_with_authorized_scope(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(0, DB::transactionLevel());
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'ACL sintética', 'owner_id' => $owner->id]);
        $folder = app(FolderService::class)->create($owner, $vault->id, ['name' => 'Pasta', 'parent_id' => null, 'tree_version' => 0]);
        $grant = app(GrantService::class)->issue($owner, $vault->id, $folder->id, $reader->id, null, 'editor');
        $epoch = (int) $vault->fresh()->authorization_epoch;
        config(['database.connections.acl_writer' => config('database.connections.pgsql')]);
        $writer = DB::connection('acl_writer');
        $this->assertNotSame($writer->getPdo(), DB::connection()->getPdo());
        try {
            $writer->beginTransaction();
            DB::setDefaultConnection('acl_writer');
            app(GrantService::class)->revoke($owner, $vault->id, $grant);
            DB::setDefaultConnection('pgsql');
            DB::statement("SET lock_timeout = '250ms'");
            try {
                DB::transaction(fn () => AccessResolver::lock($reader, $vault->id, 'write', folderId: $folder->id));
                $this->fail('Leitura de autorização atravessou revogação concorrente.');
            } catch (QueryException $error) {
                $this->assertSame('55P03', (string) $error->getCode());
            } finally {
                DB::statement('RESET lock_timeout');
            }
            $writer->commit();
            $this->assertFalse(AccessResolver::allows($reader, $vault->id, 'read', $folder->id));
            $this->assertGreaterThan($epoch, (int) $vault->fresh()->authorization_epoch);
            try {
                DB::transaction(fn () => AccessResolver::lock($reader, $vault->id, 'write', folderId: $folder->id));
                $this->fail('Escrita após revogação.');
            } catch (HttpExceptionInterface $error) {
                $this->assertSame(403, $error->getStatusCode());
            }
        } finally {
            DB::setDefaultConnection('pgsql');
            if ($writer->transactionLevel() > 0) {
                $writer->rollBack();
            }
            DB::disconnect('acl_writer');
            DB::transaction(function () use ($owner, $reader, $vault, $folder): void {
                DB::table('acl_grants')->where('vault_id', $vault->id)->delete();
                DB::table('folders')->where('id', $folder->id)->delete();
                DB::table('vaults')->where('id', $vault->id)->delete();
                DB::table('personal_spaces')->whereIn('user_id', [$owner->id, $reader->id])->delete();
                DB::table('users')->whereIn('id', [$owner->id, $reader->id])->delete();
            });
        }
    }
}
