<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\GrantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class LocalVaultHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    public function test_import_creates_new_private_vault_with_nested_markdown_and_exact_bytes(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $body = "  # Introdução\r\n\r\nTexto com espaços.  \n";
        $this->actingAs($owner);
        $original = $this->postJson('/api/vaults', ['name' => 'Estudos'])->assertCreated()->json('data.id');
        $payload = ['kind' => 'folder', 'name' => 'Estudos', 'entries' => [
            ['path' => 'Redes/DNS/Guia.md', 'encoded' => base64_encode($body)],
            ['path' => 'Raiz.md', 'encoded' => ''],
        ]];
        $id = $this->postJson('/api/vaults/import', $payload)->assertCreated()->assertJsonPath('data.complete', true)
            ->assertJsonPath('data.notes', 2)->json('data.id');
        $this->assertNotSame($original, $id);
        $this->assertDatabaseHas('vaults', ['id' => $id, 'owner_id' => $owner->id]);
        $folder = DB::table('folders')->where('vault_id', $id)->where('name', 'DNS')->first();
        $this->assertNotNull($folder);
        $note = DB::table('notes')->where('vault_id', $id)->where('title', 'Guia')->first();
        $this->assertEquals($folder->id, $note->folder_id);
        $this->getJson("/api/vaults/$id/notes/$note->id")->assertOk()->assertJsonPath('data.body', $body)->assertJsonPath('data.version', 1);
        $this->assertDatabaseMissing('notes', ['vault_id' => $original, 'title' => 'Guia']);
        $this->actingAs($other)->getJson("/api/vaults/$id/notes/$note->id")->assertForbidden();
    }

    public function test_invalid_batch_creates_no_vault(): void
    {
        $this->actingAs(User::factory()->create());
        // Exercise validation independently of the per-minute import throttle.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $before = Vault::count();
        foreach ([['../Fuga.md'], ['Docs/../Fuga.md'], ['a.md', 'A.md'], ['pasta/CON.pdf'], [' Pasta.md']] as $paths) {
            $this->postJson('/api/vaults/import', ['kind' => 'folder', 'name' => 'Recusado', 'entries' => array_map(fn ($path) => ['path' => $path, 'encoded' => base64_encode('Texto seguro')], $paths)])->assertStatus(422);
            $this->assertSame($before, Vault::count());
        }
    }

    public function test_mixed_folder_preserves_original_and_only_markdown_is_editable(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);
        $plan = $this->postJson('/api/vaults/import', ['kind' => 'folder-plan', 'name' => 'Misto', 'entries' => [
            ['path' => 'Anexos/arquivo.bin'], ['path' => 'Anexos/Nota.md'],
        ]])->assertCreated()->assertJsonPath('data.complete', true)->json('data');
        $id = $plan['id'];
        $bytes = "\x00\xfforiginal\n";
        $key = (string) \Illuminate\Support\Str::uuid();
        $upload = fn () => $this->withHeaders(['Accept' => 'application/json', 'Idempotency-Key' => $key])->post("/api/vaults/$id/import-entry", [
            'filename' => 'arquivo.bin', 'folder_id' => $plan['folders']['Anexos'],
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('arquivo.bin', $bytes),
        ]);
        $note = $upload()->assertCreated()->json('data.id');
        $this->assertSame($note, $upload()->assertCreated()->json('data.id'));
        $record = \App\Models\Note::findOrFail($note);
        $this->assertSame(hash('sha256', $bytes), $record->original_sha256);
        $this->assertSame($bytes, Storage::disk('local')->get($record->originalPath()));
        $this->getJson("/api/vaults/$id/notes/$note")->assertOk()->assertJsonPath('data.can_edit', false)->assertJsonPath('data.can_archive', true);
        $this->putJson("/api/vaults/$id/notes/$note", ['title' => 'Alterado', 'body' => 'Não', 'version' => 1])->assertStatus(409);
        $this->get("/vaults/$id/notes/$note/download")->assertOk()->assertDownload('arquivo.bin');
        $this->get("/vaults/$id/notes/$note/download?inline=1")->assertStatus(415);
        $this->deleteJson("/api/vaults/$id/notes/$note", ['version' => 1])->assertOk();
        $this->getJson("/api/vaults/$id/notes/$note")->assertNotFound();
        $this->postJson("/api/vaults/$id/notes/$note/restore", ['version' => 2])->assertOk();
        $this->actingAs($other)->getJson("/api/vaults/$id/notes/$note")->assertForbidden();
        $this->get("/vaults/$id/notes/$note/download")->assertForbidden();
    }

    public function test_zip_import_keeps_internal_root_and_zip_name_and_ignores_inert_settings(): void
    {
        $this->actingAs(User::factory()->create());
        $file = tempnam(sys_get_temp_dir(), 'cianita-zip-test-');
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addEmptyDir('Biblioteca');
            $zip->addFromString('Biblioteca/.obsidian/app.json', '{}');
            $zip->addFromString('Biblioteca/Redes/Nota.md', '# Conteúdo de teste');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertTrue($zip->setCompressionIndex($i, ZipArchive::CM_STORE));
            }
            $this->assertTrue($zip->close());
            $id = $this->postJson('/api/vaults/import', ['kind' => 'zip', 'name' => 'Arquivo', 'encoded' => base64_encode(file_get_contents($file))])
                ->assertCreated()->assertJsonPath('data.name', 'Arquivo')->assertJsonPath('data.complete', true)->assertJsonPath('data.ignored', 1)->json('data.id');
            $this->assertDatabaseHas('folders', ['vault_id' => $id, 'name' => 'Redes']);
            $this->assertDatabaseHas('folders', ['vault_id' => $id, 'name' => 'Biblioteca']);
            $this->assertDatabaseMissing('folders', ['vault_id' => $id, 'name' => '.obsidian']);
            $before = Vault::count();
            $this->assertTrue($zip->open($file));
            $this->assertTrue($zip->setCompressionName('Biblioteca/Redes/Nota.md', ZipArchive::CM_DEFLATE));
            $this->assertTrue($zip->close());
            $this->postJson('/api/vaults/import', ['kind' => 'zip', 'name' => 'Recusar', 'encoded' => base64_encode(file_get_contents($file))])->assertStatus(422);
            $this->assertSame($before, Vault::count());
        } finally {
            @unlink($file);
        }
    }

    public function test_multipart_zip_stages_files_preserves_original_and_rejects_traversal(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $file = tempnam(sys_get_temp_dir(), 'cianita-zip-r22-');
        $zip = new ZipArchive;
        $body = str_repeat("Texto de teste.\r\n\r\n", 4000);
        $binary = random_bytes(1048576);
        try {
            $this->assertTrue($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addEmptyDir('Biblioteca');
            $zip->addEmptyDir('Biblioteca/Vazia');
            $zip->addFromString('Biblioteca/Nota.md', $body);
            $zip->addFromString('Biblioteca/Original.bin', $binary);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertTrue($zip->setCompressionIndex($i, ZipArchive::CM_STORE));
            }
            $this->assertTrue($zip->close());
            $id = $this->withHeaders(['Accept' => 'application/json'])->post('/api/vaults/import', ['kind' => 'zip', 'name' => 'Arquivo', 'archive' => new \Illuminate\Http\UploadedFile($file, 'Arquivo.zip', 'application/zip', null, true)])->assertCreated()->assertJsonPath('data.complete', true)->assertJsonPath('data.notes', 2)->json('data.id');
            $this->assertDatabaseHas('folders', ['vault_id' => $id, 'name' => 'Vazia']);
            $note = \App\Models\Note::where('vault_id', $id)->where('title', 'Nota')->firstOrFail();
            $this->getJson("/api/vaults/$id/notes/{$note->id}")->assertOk()->assertJsonPath('data.body', $body);
            $this->postJson("/api/vaults/$id/notes/{$note->id}/preview", [])->assertOk()->assertJsonStructure(['data' => ['html','blocks']]);
            $original = \App\Models\Note::where('vault_id', $id)->where('title', 'Original.bin')->firstOrFail();
            $this->assertSame(hash('sha256', $binary), $original->original_sha256);
            $this->assertSame($binary, Storage::disk('local')->get($original->originalPath()));
            $before = Vault::count();
            $this->assertTrue($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $zip->addFromString('../fora.md', 'Recusar');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertTrue($zip->setCompressionIndex($i, ZipArchive::CM_STORE));
            }
            $this->assertTrue($zip->close());
            $this->post('/api/vaults/import', ['kind' => 'zip', 'name' => 'Recusar', 'archive' => new \Illuminate\Http\UploadedFile($file, 'bad.zip', 'application/zip', null, true)])->assertStatus(422);
            $this->assertSame($before, Vault::count());
        } finally {
            @unlink($file);
        }
    }

    public function test_folder_plan_preserves_empty_directories_for_workspace_tree(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->postJson('/api/vaults/import', ['kind' => 'folder-plan', 'name' => 'Estrutura', 'entries' => [
            ['path' => 'Anotações', 'kind' => 'directory'],
            ['path' => 'Padrões/Bradesco/Canais e escalonamento.md', 'kind' => 'file'],
        ]])->assertCreated()->assertJsonPath('data.complete', true)->json('data');
        $this->assertArrayHasKey('Anotações', $data['folders']);
        $this->assertNotNull($data['folders']['Anotações']);
        $this->assertDatabaseHas('folders', ['vault_id' => $data['id'], 'name' => 'Anotações']);
    }


    public function test_history_is_private_and_restore_is_a_new_version(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $outsider = User::factory()->create(['is_instance_admin' => true]);
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Histórico'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => 'Primeiro conteúdo'])->assertCreated()->json('data.id');
        $otherNote = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Outra', 'body' => 'Outro conteúdo'])->assertCreated()->json('data.id');
        $this->putJson("/api/vaults/$vault/notes/$note", ['title' => 'Nota', 'body' => 'Segundo conteúdo', 'version' => 1])->assertOk();
        $url = "/api/vaults/$vault/notes/$note/history";
        $response = $this->getJson($url)->assertOk()->assertJsonPath('data.current_version', 2)->assertJsonCount(2, 'data.revisions');
        $first = $response->json('data.revisions.1.id');
        $this->getJson("$url?before=2")->assertOk()->assertJsonCount(1, 'data.revisions');
        $this->getJson("$url/$first")->assertOk()->assertJsonPath('data.body', 'Primeiro conteúdo');
        $this->getJson("/api/vaults/$vault/notes/$otherNote/history/$first")->assertNotFound();
        $this->putJson("/api/vaults/$vault/notes/$note", ['title' => 'Nota', 'body' => 'Primeiro conteúdo', 'version' => 2])->assertOk()->assertJsonPath('data.version', 3);
        $this->getJson($url)->assertOk()->assertJsonCount(3, 'data.revisions');
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'editor');
        $this->actingAs($reader)->getJson("/api/vaults/$vault/notes/$note")->assertOk();
        $this->getJson("$url/$first")->assertForbidden();
        $this->actingAs($outsider)->getJson($url)->assertForbidden();
    }
}
