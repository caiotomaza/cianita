<?php

namespace Tests\Integration;

use App\Models\User;
use App\Models\Vault;
use App\Support\Experimental\Search\DocumentTextCandidate;
use Illuminate\Support\Facades\DB;
use Tests\Support\DocumentIndexLab;
use Tests\TestCase;

class DocumentIndexLabTest extends TestCase
{
    private static function source(int $vault, string $id, string $format): array
    {
        return [
            'id' => $id, 'vault_id' => $vault, 'version' => 1, 'sha256' => str_repeat('a', 64),
            'source_sha256' => str_repeat($format === 'docx' ? 'b' : 'a', 64),
            'format' => $format, 'renderer' => $format === 'xlsx' ? 'xlsx-grid-v1' : 'pdfjs-6.5.438',
            'policy' => 'lab-v1', 'state' => 'committed',
        ];
    }

    private static function envelope(array $source, array $payload): array
    {
        return ['key' => DocumentTextCandidate::key($source), 'source_sha256' => $source['source_sha256'], 'payload' => $payload];
    }

    public function test_current_acl_rechecked_at_start_publication_query_and_rebuild(): void
    {
        $this->assertSame('true', getenv('CI'));
        $this->assertSame('1', getenv('CIANITA_SEARCH_LAB'));
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('cianita_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(0, DB::connection()->transactionLevel());
        [$owner, $viewer, $outsider, $vault, $other] = DB::transaction(function (): array {
            $owner = User::factory()->create();
            $viewer = User::factory()->create();
            $outsider = User::factory()->create();
            $vault = Vault::query()->create(['name' => 'Fixture documento', 'owner_id' => $owner->id]);
            $other = Vault::query()->create(['name' => 'Fixture isolada', 'owner_id' => $outsider->id]);
            $vault->members()->attach($viewer->id, ['role' => 'viewer']);

            return [$owner, $viewer, $outsider, $vault, $other];
        });
        config(['database.connections.document_reader' => config('database.connections.pgsql')]);
        $reader = DB::connection('document_reader')->getPdo();
        try {
            $reader->beginTransaction();
            $reader->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $lab = new DocumentIndexLab($reader);
            $lab->install();
            $pdf = self::source($vault->id, '00000000-0000-4000-8000-000000000001', 'pdf');
            $docx = self::source($vault->id, '00000000-0000-4000-8000-000000000002', 'docx');
            $xlsx = self::source($vault->id, '00000000-0000-4000-8000-000000000003', 'xlsx');
            $hidden = self::source($other->id, '00000000-0000-4000-8000-000000000004', 'pdf');
            $empty = self::source($vault->id, '00000000-0000-4000-8000-000000000005', 'pdf');
            foreach ([$pdf, $docx, $xlsx, $hidden, $empty] as $source) {
                $lab->fixture($source);
            }
            $outputs = [
                $pdf['id'] => self::envelope($pdf, ['Café relatório <script>']),
                $docx['id'] => self::envelope($docx, ['Café tabela']),
                $xlsx['id'] => self::envelope($xlsx, ['renderer' => 'xlsx-grid-v1', 'sha256' => $xlsx['sha256'], 'sheets' => [
                    ['name' => 'Visível', 'rows' => 1, 'cols' => 2, 'cells' => [
                        ['row' => 1, 'col' => 1, 'kind' => 'text', 'value' => 'Café planilha', 'cached' => false],
                        ['row' => 1, 'col' => 2, 'kind' => 'text', 'value' => 'cacheprivado', 'cached' => true],
                    ]],
                ]]),
                $empty['id'] => self::envelope($empty, ['']),
            ];
            $hiddenOutput = self::envelope($hidden, ['Café sigiloso']);
            $scope = [$vault->id, $other->id];
            $this->assertNull($lab->start($viewer->id, $scope, $hidden['id']));
            $this->assertFalse($lab->publish($viewer->id, $scope, $hidden['id'], $hiddenOutput));
            $this->assertTrue($lab->rebuild($owner->id, [$vault->id], $outputs));
            $this->assertTrue($lab->publish($outsider->id, [$other->id], $hidden['id'], $hiddenOutput));
            $this->assertSame(3, $lab->search($viewer->id, $scope, 'cafe')['total']);
            $this->assertSame(1, $lab->search($viewer->id, $scope, 'cafe', 'xlsx')['total']);
            $this->assertSame(0, $lab->search($viewer->id, $scope, 'cacheprivado')['total']);
            $this->assertSame(0, $lab->search($viewer->id, $scope, 'sigiloso')['total']);
            $this->assertStringNotContainsString('<script>', $lab->search($viewer->id, $scope, 'cafe', 'pdf')['hits'][0]['snippet']);
            $this->assertNull($lab->search($viewer->id, [], 'cafe'));
            $this->assertNull($lab->search($viewer->id, $scope, 'cafe', 'zip'));
            $started = $lab->start($viewer->id, $scope, $docx['id']);
            $this->assertNotNull($started);
            DB::transaction(fn () => $vault->members()->detach($viewer->id));
            $this->assertSame(0, DB::connection()->transactionLevel());
            $this->assertFalse($lab->publish($viewer->id, $scope, $docx['id'], self::envelope($started, ['Café atrasado'])));
            $this->assertSame(['total' => 0, 'hits' => []], $lab->search($viewer->id, $scope, 'cafe'));
            $this->assertSame(5, (int) $reader->query('SELECT count(*) FROM pg_temp.document_index_lab')->fetchColumn());
            $this->assertSame(3, $lab->search($owner->id, $scope, 'cafe')['total']);
            $this->assertSame(1, $lab->search($outsider->id, $scope, 'cafe')['total']);

            $new = array_replace($docx, ['version' => 2, 'source_sha256' => str_repeat('c', 64)]);
            $lab->fixture($new);
            $this->assertSame(2, $lab->search($owner->id, $scope, 'cafe')['total']);
            $this->assertFalse($lab->rebuild($owner->id, [$vault->id], $outputs));
            $this->assertSame(2, $lab->search($owner->id, $scope, 'cafe')['total']);
            $outputs[$docx['id']] = self::envelope($new, ['Café atualizado']);
            $this->assertTrue($lab->rebuild($owner->id, [$vault->id], $outputs));
            $this->assertSame(3, $lab->search($owner->id, $scope, 'cafe')['total']);
            $this->assertSame(1, $lab->search($owner->id, $scope, 'atualizado')['total']);
            $this->assertSame(1, $lab->search($outsider->id, $scope, 'sigiloso')['total']);
            $reader->exec("UPDATE pg_temp.document_sources_lab SET state = 'quarantined' WHERE format = 'docx'");
            $this->assertNull($lab->start($owner->id, $scope, $docx['id']));
            $this->assertSame(2, $lab->search($owner->id, $scope, 'cafe')['total']);
        } finally {
            if ($reader->inTransaction()) {
                $reader->rollBack();
            }
            DB::disconnect('document_reader');
            DB::transaction(function () use ($owner, $viewer, $outsider, $vault, $other): void {
                DB::table('vault_user')->whereIn('vault_id', [$vault->id, $other->id])->delete();
                DB::table('vaults')->whereIn('id', [$vault->id, $other->id])->delete();
                DB::table('personal_spaces')->whereIn('user_id', [$owner->id, $viewer->id, $outsider->id])->delete();
                DB::table('users')->whereIn('id', [$owner->id, $viewer->id, $outsider->id])->delete();
            });
        }
    }
}
