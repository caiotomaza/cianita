<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Notes\NoteWriteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FolderOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalized_tree_and_note_moves_preserve_content_and_isolation(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $outsider = User::factory()->create();
        $vault = Vault::query()->create(['owner_id' => $owner->id, 'name' => 'Cofre sintético']);
        $other = Vault::query()->create(['owner_id' => $outsider->id, 'name' => 'Outro cofre']);
        $vault->members()->attach($viewer->id, ['role' => 'viewer']);
        $url = "/api/vaults/{$vault->id}/folders";
        $root = $this->actingAs($owner)->postJson($url, ['folder_name' => "Cafe\u{0301}", 'parent_id' => null, 'tree_version' => 0])
            ->assertCreated()->assertJsonPath('data.name', 'Café')->json('data.id');
        $this->postJson($url, ['folder_name' => 'CAFÉ', 'parent_id' => null, 'tree_version' => 1])->assertConflict();
        $this->postJson($url, ['folder_name' => '../a', 'parent_id' => null, 'tree_version' => 1])->assertUnprocessable();
        $this->postJson($url, ['folder_name' => ' Outro', 'parent_id' => null, 'tree_version' => 1])->assertUnprocessable();
        $child = $this->postJson($url, ['folder_name' => 'Filho', 'parent_id' => $root, 'tree_version' => 1])->assertCreated()->json('data.id');
        $this->postJson("$url/$root/actions/move", ['parent_id' => $child, 'tree_version' => 2, 'version' => 1])->assertConflict();
        $foreign = $this->actingAs($outsider)->postJson("/api/vaults/{$other->id}/folders", ['folder_name' => 'Privada', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $this->getJson($url)->assertForbidden();
        $this->actingAs($viewer)->getJson($url)->assertOk()->assertJsonCount(2, 'data.folders')->assertJsonMissing(['name' => 'Privada']);
        $this->postJson($url, ['folder_name' => 'Não', 'parent_id' => null, 'tree_version' => 2])->assertForbidden();
        $this->actingAs($owner)->postJson("$url/$child/actions/move", ['parent_id' => $foreign, 'tree_version' => 2, 'version' => 1])->assertNotFound();
        $this->postJson("$url/$root/actions/rename", ['folder_name' => 'Projetos', 'tree_version' => 2, 'version' => 1])
            ->assertOk()->assertJsonPath('data.preview.changed_paths', 2);
        $this->assertDatabaseHas('folders', ['id' => $root, 'name' => 'Café']);
        $this->postJson("$url/$root/actions/rename", ['folder_name' => 'Projetos', 'tree_version' => 2, 'version' => 1, 'confirm' => true])->assertOk();
        $this->postJson("$url/$child/actions/move", ['parent_id' => null, 'tree_version' => 2, 'version' => 1, 'confirm' => true])->assertConflict();
        $this->postJson("$url/$child/actions/move", ['parent_id' => null, 'tree_version' => 3, 'version' => 1, 'confirm' => true])->assertOk();
        $this->getJson($url)->assertJsonPath('data.folders.1.path', 'Filho');
        $this->postJson("$url/$root/actions/archive", ['tree_version' => 4, 'version' => 2])->assertOk();
        $this->actingAs($viewer)->getJson($url)->assertJsonCount(1, 'data.folders');
        $this->actingAs($owner)->postJson("$url/$root/actions/restore", ['tree_version' => 5, 'version' => 3])->assertOk();
        $this->actingAs($viewer)->postJson("$url/rename-vault", ['name' => 'Negado', 'tree_version' => 6])->assertForbidden();
        $this->actingAs($owner)->postJson("$url/rename-vault", ['name' => 'Renomeado', 'tree_version' => 5])->assertConflict();
        $this->postJson("$url/rename-vault", ['name' => 'Renomeado', 'tree_version' => 6])->assertOk()->assertJsonPath('data.tree_version', 7);
        $this->assertDatabaseHas('vaults', ['id' => $vault->id, 'name' => 'Renomeado']);
        $this->withoutVite()->get("/vaults/{$vault->id}/folders")->assertOk()->assertSee('Projetos')->assertSee('Renomeado');
    }

    public function test_note_move_is_versioned_and_does_not_write_markdown(): void
    {
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['owner_id' => $owner->id, 'name' => 'Cofre sintético']);
        $url = "/api/vaults/{$vault->id}/folders";
        $folder = $this->actingAs($owner)->postJson($url, ['folder_name' => 'Destino', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        Storage::fake('local');
        $body = "Texto sintético\r\n[[link]]\n";
        $note = app(NoteWriteService::class)->write($vault, null, 'Nota', $body, null, $owner);
        $revision = $note->revision_id;
        $path = "$url/notes/{$note->id}/move";
        $data = ['parent_id' => $folder, 'tree_version' => 1, 'version' => 1];
        $this->postJson($path, $data)->assertOk()->assertJsonPath('data.preview.to', 'Destino');
        $this->assertNull($note->fresh()->folder_id);
        $this->postJson($path, $data + ['confirm' => true])->assertOk()->assertJsonPath('data.note.version', 2);
        $this->assertSame($revision, $note->fresh()->revision_id);
        $this->assertSame($body, app(NoteWriteService::class)->read($note->fresh()));
        $this->assertSame(1, DB::table('note_revisions')->where('note_id', $note->id)->count());
        $this->postJson($path, $data + ['confirm' => true])->assertConflict();
        $this->postJson("$url/$folder/actions/archive", ['tree_version' => 2, 'version' => 1])->assertConflict();
        $noteUrl = "/api/vaults/{$vault->id}/notes/{$note->id}";
        $this->putJson($noteUrl, ['title' => 'Nota', 'body' => 'Nova', 'version' => 1])->assertConflict();
        $this->deleteJson($noteUrl, ['version' => 2])->assertOk();
        $this->postJson("$url/$folder/actions/archive", ['tree_version' => 2, 'version' => 1])->assertOk();
        $this->postJson("$noteUrl/restore", ['version' => 3])->assertConflict();
        $this->postJson("$url/$folder/actions/restore", ['tree_version' => 3, 'version' => 2])->assertOk();
        $this->postJson("$noteUrl/restore", ['version' => 3])->assertOk();
        $this->assertSame($body, app(NoteWriteService::class)->read($note->fresh()));
    }
}
