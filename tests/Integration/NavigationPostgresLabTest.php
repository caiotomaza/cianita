<?php

namespace Tests\Integration;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use App\Support\Experimental\Knowledge\MarkdownMetadataCandidate;
use App\Support\Experimental\Knowledge\NavigationCandidate;
use App\Support\VaultMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

/** Laboratório do esquema real de ACL direta; caminhos/grupos/favoritos não persistidos. */
class NavigationPostgresLabTest extends TestCase
{
    public function test_graph_and_preferences_recheck_committed_revocation_on_another_connection(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(0, DB::connection()->transactionLevel());
        Storage::fake('local');
        $storage = new NoteWriteService(new StorageQuotaService());
        [$owner, $reader, $outsider, $vault, $other, $a, $b, $hidden] = DB::transaction(function () use ($storage): array {
            $owner = User::factory()->create();
            $reader = User::factory()->create();
            $outsider = User::factory()->create();
            $vault = Vault::query()->create(['name' => 'Fixture navegação', 'owner_id' => $owner->id]);
            $other = Vault::query()->create(['name' => 'Fixture isolada', 'owner_id' => $outsider->id]);
            $vault->members()->attach($reader->id, ['role' => 'viewer']);
            $a = $storage->write($vault, null, 'Origem', "# Início\n[[Destino]] [[Privada]]", null, $owner);
            $b = $storage->write($vault, null, 'Destino', "## Detalhe\n[[Origem]]", null, $owner);
            $hidden = $storage->write($other, null, 'Privada', "# Segredo sintético\n[[Origem]]", null, $outsider);

            return [$owner, $reader, $outsider, $vault, $other, $a, $b, $hidden];
        });
        // Caminhos lógicos explicitamente sintéticos, nunca derivados do storage físico.
        $paths = [$a->id => 'Origem.md', $b->id => 'Destino.md', $hidden->id => 'Privada.md'];
        $stored = [$b->id, $hidden->id];
        config(['database.connections.navigation_reader' => config('database.connections.pgsql')]);
        $pdo = DB::connection('navigation_reader')->getPdo();
        try {
            $this->assertNotSame(DB::connection()->getPdo(), $pdo);
            $pdo->beginTransaction();
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $pdo->exec("SET LOCAL statement_timeout = '2s'");
            $read = function (int $actor, int $scope, ?string $selected, array $favorites) use ($pdo, $paths, $storage): ?array {
                $roles = VaultMembership::rolesFor('view');
                $slots = implode(', ', array_fill(0, count($roles), '?'));
                // Autorizar antes de ler conteúdo; papel atual e versão confirmada.
                $sql = <<<SQL
                    SELECT n.id, n.vault_id, n.version, n.title, r.sha256, n.revision_id
                    FROM notes n JOIN vaults v ON v.id = n.vault_id
                    JOIN note_revisions r ON r.id = n.revision_id AND r.note_id = n.id AND r.vault_id = n.vault_id
                    WHERE n.vault_id = ? AND n.deleted_at IS NULL AND n.version >= 1
                        AND r.status = 'committed' AND r.version BETWEEN 1 AND n.version AND r.title = n.title
                        AND EXISTS (SELECT 1 FROM users u WHERE u.id = ?)
                        AND (v.owner_id = ? OR EXISTS (SELECT 1 FROM vault_user m
                            WHERE m.vault_id = v.id AND m.user_id = ? AND m.role IN ($slots)))
                    ORDER BY n.id LIMIT 65
                    SQL;
                $statement = $pdo->prepare($sql);
                $bindings = [$scope, $actor, $actor, $actor, ...$roles];
                $statement->execute($bindings);
                $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
                if (count($rows) > 64) {
                    return null;
                }
                $visible = [];
                $derived = [];
                foreach ($rows as $row) {
                    $note = Note::query()->where('vault_id', $scope)->whereKey($row['id'])->first();
                    if ($note === null || $note->version !== (int) $row['version'] || $note->revision_id !== $row['revision_id']
                        || ! isset($paths[$row['id']])) {
                        return null;
                    }
                    $analysis = MarkdownMetadataCandidate::analyze($storage->read($note), true);
                    $visible[] = [
                        'id' => $row['id'], 'vault_id' => $scope, 'version' => (int) $row['version'],
                        'title' => $row['title'], 'path' => $paths[$row['id']], 'sha256' => $row['sha256'],
                        'active' => true, 'editable' => false,
                    ];
                    $derived[$row['id']] = ['vault_id' => $scope, 'version' => (int) $row['version'], 'analysis' => $analysis];
                }
                // Segunda consulta antes da serialização; não promete lock ou cancelamento em voo.
                $statement->execute($bindings);
                if ($rows !== $statement->fetchAll(PDO::FETCH_ASSOC)) {
                    return null;
                }

                return NavigationCandidate::build($actor, $scope, $selected, $visible, $derived, $actor, $scope, $favorites);
            };

            $view = $read($reader->id, $vault->id, $a->id, $stored);
            $this->assertNotNull($view);
            $this->assertCount(2, $view['nodes']);
            $this->assertCount(2, $view['edges']);
            $this->assertSame([$b->id], $view['favorites']);
            $this->assertSame([['ordinal' => 0, 'level' => 1, 'text' => 'Início']], $view['outline']);
            $this->assertStringNotContainsString($hidden->id, json_encode($view, JSON_THROW_ON_ERROR));
            $this->assertStringNotContainsString('Privada', json_encode($view, JSON_THROW_ON_ERROR));
            $this->assertNull($read($reader->id, $other->id, $hidden->id, []));
            $this->assertSame([], $read($owner->id, $vault->id, $a->id, [])['favorites']);
            DB::transaction(fn () => $vault->members()->detach($reader->id));
            $this->assertSame(0, DB::connection()->transactionLevel());
            $this->assertNull($read($reader->id, $vault->id, $a->id, $stored));
            $this->assertSame([
                'vault_id' => $vault->id, 'selected' => null, 'nodes' => [], 'edges' => [], 'outline' => [], 'favorites' => [],
            ], $read($reader->id, $vault->id, null, $stored));
            $this->assertCount(2, $read($owner->id, $vault->id, $a->id, [])['nodes']);
            $this->assertSame($a->revision->sha256, hash('sha256', $storage->read($a)));
            $this->assertSame($hidden->revision->sha256, hash('sha256', $storage->read($hidden)));
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            DB::disconnect('navigation_reader');
            DB::transaction(function () use ($owner, $reader, $outsider, $vault, $other, $a, $b, $hidden): void {
                foreach ([$a, $b, $hidden] as $note) {
                    DB::table('notes')->where('id', $note->id)->where('vault_id', $note->vault_id)->update(['revision_id' => null]);
                    DB::table('note_revisions')->where('note_id', $note->id)->where('vault_id', $note->vault_id)->delete();
                    Note::query()->whereKey($note->id)->where('vault_id', $note->vault_id)->forceDelete();
                }
                DB::table('vault_user')->where('vault_id', $vault->id)->where('user_id', $reader->id)->delete();
                DB::table('vaults')->where('id', $vault->id)->where('owner_id', $owner->id)->delete();
                DB::table('vaults')->where('id', $other->id)->where('owner_id', $outsider->id)->delete();
                DB::table('personal_spaces')->whereIn('user_id', [$owner->id, $reader->id, $outsider->id])->delete();
                DB::table('users')->whereIn('id', [$owner->id, $reader->id, $outsider->id])->delete();
            });
        }
    }
}
