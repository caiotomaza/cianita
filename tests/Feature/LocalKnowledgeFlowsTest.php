<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Identity\GrantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LocalKnowledgeFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    public function test_sharing_uses_existing_grants_and_revocation_not_instance_admin(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $outsider = User::factory()->create();
        $outsider->is_instance_admin = true;
        $outsider->save();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Cofre de teste'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Privada', 'body' => 'Marcador'])->assertCreated()->json('data.id');
        $this->get("/vaults/$vault/sharing")->assertOk();
        $this->post("/vaults/$vault/sharing", ['email' => $reader->email, 'role' => 'viewer'])->assertRedirect();
        $grant = DB::table('acl_grants')->where('vault_id', $vault)->where('user_id', $reader->id)->value('id');
        $this->assertNotNull($grant);
        $this->actingAs($reader)->getJson("/api/vaults/$vault/notes/$note")->assertOk();
        $this->get("/vaults/$vault/sharing")->assertForbidden();
        $this->actingAs($outsider)->get("/vaults/$vault/sharing")->assertForbidden();
        $this->actingAs($owner)->post("/vaults/$vault/sharing/$grant/revoke")->assertRedirect();
        $this->assertNotNull(DB::table('acl_grants')->where('id', $grant)->value('revoked_at'));
        $this->actingAs($reader)->getJson("/api/vaults/$vault/notes/$note")->assertForbidden();
    }

    public function test_preview_search_and_download_never_return_private_notes(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Meu cofre'])->assertCreated()->json('data.id');
        $body = '# Marcador' . "\n\n<script>alert(1)</script>\n![x](https://invalid.example/image.png)";
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Teste', 'body' => $body])->assertCreated()->json('data.id');
        $preview = $this->postJson("/api/vaults/$vault/notes/$note/preview", [])->assertOk()->json('data.html');
        $this->assertStringContainsString('<h1>Marcador</h1>', $preview);
        $this->assertStringNotContainsString('<script>', $preview);
        $this->assertStringNotContainsString('<img', $preview);
        $this->postJson("/api/vaults/$vault/search", ['query' => 'marcador'])->assertOk()->assertJsonPath('data.0.id', $note);
        $this->get("/vaults/$vault/notes/$note/download")->assertOk()->assertContent($body);
        $this->actingAs($other)->postJson("/api/vaults/$vault/search", ['query' => 'marcador'])->assertForbidden();
        $this->postJson("/api/vaults/$vault/notes/$note/preview", [])->assertForbidden();
        $this->get("/vaults/$vault/notes/$note/download")->assertForbidden();
    }

    public function test_reading_properties_preserves_bytes_and_authorization(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Leitura'])->assertCreated()->json('data.id');
        $body = "---\ntipo: referencia\ntags: [\"redes\", \"teste\"]\nfontes: [\"A, B\", \"C 12:34\"]\n---\n\n# Nota\n\n> [!warning] Atenção";
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => $body])->assertCreated()->json('data.id');
        $preview = $this->postJson("/api/vaults/$vault/notes/$note/preview", [])->assertOk()
            ->assertJsonPath('data.frontmatter.properties.tags', ['redes', 'teste'])
            ->assertJsonPath('data.frontmatter.properties.fontes', ['A, B', 'C 12:34'])
            ->assertJsonPath('data.version', 1)->json('data.html');
        $this->assertStringNotContainsString('tipo:', $preview);
        $this->assertStringContainsString('md-callout--warning', $preview);
        $this->get("/vaults/$vault/notes/$note/download")->assertOk()->assertContent($body);
        $this->actingAs($outsider)->postJson("/api/vaults/$vault/notes/$note/preview", [])->assertForbidden();
    }

    public function test_private_embedded_image_is_served_only_for_authorized_active_original(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $outsider = User::factory()->create(['is_instance_admin' => true]);
        $this->actingAs($owner);
        $plan = $this->postJson('/api/vaults/import', ['kind' => 'folder-plan', 'name' => 'Imagens', 'entries' => [
            ['path' => 'Imagens/Foto.png'], ['path' => 'Vazia', 'kind' => 'directory'],
        ]])->assertCreated()->json('data');
        $vault = $plan['id'];
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aH2sAAAAASUVORK5CYII=');
        $image = $this->withHeaders(['Accept' => 'application/json', 'Idempotency-Key' => (string) \Illuminate\Support\Str::uuid()])->post("/api/vaults/$vault/import-entry", [
            'filename' => 'Foto.png', 'folder_id' => $plan['folders']['Imagens'],
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('Foto.png', $bytes),
        ])->assertCreated()->json('data.id');
        $this->flushHeaders();
        $body = "> [!note] Figura\n> ![[Imagens/Foto.png]]";
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => $body])->assertCreated()->json('data.id');
        $url = "/vaults/$vault/notes/$image/image";
        $preview = "/api/vaults/$vault/notes/$note/preview";
        $this->assertStringContainsString('src="'.$url.'"', $this->postJson($preview)->assertOk()->json('data.html'));
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/vaults/$vault/notes/$note/download")->assertOk()->assertContent($body);
        $this->actingAs($outsider)->get($url)->assertForbidden();
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $this->actingAs($reader)->get($url)->assertOk();
        $this->actingAs($owner)->deleteJson("/api/vaults/$vault/notes/$image", ['version' => 1])->assertOk();
        $this->get($url)->assertNotFound();
        $this->assertStringNotContainsString('<img', $this->postJson($preview)->assertOk()->json('data.html'));
    }

    public function test_archived_note_can_be_restored_only_by_permitted_actor(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Arquivo'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Arquivada', 'body' => 'Preservar'])->assertCreated()->json('data.id');
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $this->deleteJson("/api/vaults/$vault/notes/$note", ['version' => 1])->assertOk();
        $this->get("/vaults/$vault/archive")->assertOk()->assertSee('Arquivada');
        $this->actingAs($reader)->post("/vaults/$vault/archive/$note/restore", ['version' => 2])->assertForbidden();
        $this->actingAs($owner)->post("/vaults/$vault/archive/$note/restore", ['version' => 2])->assertRedirect();
        $this->getJson("/api/vaults/$vault/notes/$note")->assertOk()->assertJsonPath('data.body', 'Preservar')->assertJsonPath('data.version', 3);
    }

    public function test_references_are_resolved_only_in_current_authorized_vault(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Referências'])->assertCreated()->json('data.id');
        $target = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Destino', 'body' => '# Destino'])->assertCreated()->json('data.id');
        $source = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Origem', 'body' => '[[Destino]]'])->assertCreated()->json('data.id');
        $this->getJson("/api/vaults/$vault/notes/$source/references")->assertOk()->assertJsonPath('data.available', true)->assertJsonPath('data.links.0.id', $target);
        $this->getJson("/api/vaults/$vault/notes/$target/references")->assertOk()->assertJsonPath('data.backlinks.0.id', $source);
        $this->getJson("/api/vaults/$vault/graph")->assertOk()->assertJsonPath('data.available', true)
            ->assertJsonCount(2, 'data.nodes')->assertJsonCount(1, 'data.edges')
            ->assertJsonPath('data.edges.0.source', $source)->assertJsonPath('data.edges.0.target', $target);
        $this->actingAs($outsider)->getJson("/api/vaults/$vault/notes/$target/references")->assertForbidden();
        $this->getJson("/api/vaults/$vault/graph")->assertForbidden();
    }

    public function test_graph_supports_282_notes_without_old_count_limit_and_preserves_acl(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Grafo de laboratório'])->assertCreated()->json('data.id');
        $ids = [];
        for ($i = 0; $i < 282; $i++) {
            $ids[] = $this->postJson("/api/vaults/$vault/notes", [
                'title' => 'Nota '.$i, 'body' => $i === 0 ? '# Raiz' : '[[Nota '.($i - 1).']]',
            ])->assertCreated()->json('data.id');
        }
        $response = $this->getJson("/api/vaults/$vault/graph")->assertOk()
            ->assertJsonPath('data.available', true)->assertJsonPath('data.partial', false)
            ->assertJsonCount(282, 'data.nodes')->assertJsonCount(281, 'data.edges');
        $this->assertContains(['source' => $ids[281], 'target' => $ids[280]], $response->json('data.edges'));
        $this->getJson("/api/vaults/$vault/notes/{$ids[281]}/references")->assertOk()
            ->assertJsonPath('data.links.0.id', $ids[280]);
        $this->actingAs($outsider)->getJson("/api/vaults/$vault/graph")->assertForbidden();
    }

    public function test_graph_retains_nodes_with_unanalyzable_sources_and_only_verified_edges(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Grafo parcial'])->assertCreated()->json('data.id');
        $target = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Destino', 'body' => '# Destino'])->assertCreated()->json('data.id');
        $source = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Origem', 'body' => '[[Destino]] [explícito](Destino.md)'])->assertCreated()->json('data.id');
        $unknown = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Complexa', 'body' => '<div>HTML não analisável</div>'])->assertCreated()->json('data.id');
        $graph = $this->getJson("/api/vaults/$vault/graph")->assertOk()->assertJsonPath('data.partial', true)
            ->assertJsonCount(3, 'data.nodes')->assertJsonCount(1, 'data.edges')->json('data');
        $this->assertContains(['id' => $unknown, 'title' => 'Complexa'], $graph['nodes']);
        $this->assertSame(['source' => $source, 'target' => $target], $graph['edges'][0]);
        $this->getJson("/api/vaults/$vault/notes/$source/references")->assertOk()->assertJsonPath('data.available', false);
        $folder = $this->postJson("/api/vaults/$vault/folders", ['folder_name' => 'Compartilhada', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        app(GrantService::class)->issue($owner, $vault, $folder, $reader->id, null, 'viewer');
        $this->actingAs($reader)->getJson("/api/vaults/$vault/graph")->assertOk()
            ->assertJsonPath('data.available', false)->assertJsonCount(0, 'data.nodes')->assertJsonCount(0, 'data.edges');
    }

    public function test_markdown_export_is_not_a_global_or_reader_capability(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Exportável'])->assertCreated()->json('data.id');
        $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => '# Exportável'])->assertCreated();
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $payload = $this->get("/vaults/$vault/export-markdown")->assertOk()->assertHeader('Content-Type', 'application/zip')->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $payload);
        $this->actingAs($reader)->get("/vaults/$vault/export-markdown")->assertForbidden();
    }
}
