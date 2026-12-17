<?php

namespace Tests\Integration;

use App\Models\User;
use App\Services\Identity\AccountService;
use App\Services\Identity\GroupService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Throwable;

/** Transações sobrepostas em duas conexões reais; somente laboratório descartável. */
class GroupOwnershipPostgresTest extends TestCase
{
    public function test_concurrent_transfer_and_deactivation_cannot_remove_last_owner(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(0, DB::transactionLevel());
        $owner = User::factory()->create(['password' => 'senha-sintetica-titular']);
        $successor = User::factory()->create();
        $admin = User::factory()->create();
        app(AccountService::class)->grantAdmin($admin->email);
        $admin = $admin->fresh();
        $groups = app(GroupService::class);
        $group = $groups->create($owner, 'Sucessão concorrente');
        $groups->action($owner, $group, 'invite', ['email' => $successor->email]);
        $invitation = DB::table('group_invitations')->where('group_id', $group)->value('id');
        $groups->action($successor, $group, 'respond', ['invitation_id' => $invitation, 'decision' => 'accept']);
        config(['database.connections.group_writer' => config('database.connections.pgsql')]);
        $writer = DB::connection('group_writer');
        $this->assertNotSame($writer->getPdo(), DB::connection('pgsql')->getPdo());
        try {
            $writer->beginTransaction();
            DB::setDefaultConnection('group_writer');
            $groups->action($owner, $group, 'transfer', [
                'target_id' => $successor->id, 'password' => 'senha-sintetica-titular', 'confirm_transfer' => true,
            ]);
            DB::setDefaultConnection('pgsql');
            DB::statement("SET lock_timeout = '250ms'");
            try {
                app(AccountService::class)->status($admin, $successor->id, false);
                $this->fail('Desativação atravessou lock de sucessão.');
            } catch (QueryException $error) {
                $this->assertSame('55P03', (string) $error->getCode());
            } finally {
                DB::statement('RESET lock_timeout');
            }
            $writer->commit();
            try {
                app(AccountService::class)->status($admin, $successor->id, false);
                $this->fail('Último titular desativado.');
            } catch (HttpException $error) {
                $this->assertSame(409, $error->getStatusCode());
            }
            $this->assertTrue($successor->fresh()->is_active);
            $this->assertDatabaseHas('group_memberships', ['group_id' => $group, 'user_id' => $successor->id, 'role' => 'owner', 'membership_active' => true]);
            // A constraint também rejeita mutação SQL inconsistente, sem depender da UI.
            foreach ([
                fn () => DB::table('group_memberships')->where('group_id', $group)->where('user_id', $successor->id)->delete(),
                fn () => DB::table('users')->where('id', $successor->id)->update(['is_active' => false]),
                fn () => DB::table('knowledge_groups')->insert(['name' => 'Sem espaço ou titular']),
            ] as $invalid) {
                try {
                    DB::transaction(function () use ($invalid): void {
                        $invalid();
                        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
                    });
                    $this->fail('Invariante de grupo não aplicada.');
                } catch (Throwable $error) {
                    $this->assertSame('23514', (string) $error->getCode());
                }
            }
            $this->assertDatabaseMissing('knowledge_groups', ['name' => 'Sem espaço ou titular']);
            $this->assertSame(1, DB::table('collective_spaces')->where('group_id', $group)->count());
            $this->assertSame(1, DB::table('group_memberships')->where('group_id', $group)->where('role', 'owner')->count());
        } finally {
            DB::setDefaultConnection('pgsql');
            if ($writer->transactionLevel() > 0) {
                $writer->rollBack();
            }
            DB::disconnect('group_writer');
            // Excluir somente fixtures deste laboratório, nunca via runtime.
            DB::transaction(function () use ($group, $owner, $successor, $admin): void {
                foreach (['group_events', 'group_invitations', 'group_memberships', 'collective_spaces'] as $table) {
                    DB::table($table)->where('group_id', $group)->delete();
                }
                DB::table('knowledge_groups')->where('id', $group)->delete();
                $ids = [$owner->id, $successor->id, $admin->id];
                DB::table('personal_spaces')->whereIn('user_id', $ids)->delete();
                DB::table('users')->whereIn('id', $ids)->delete();
            });
        }
    }
}
