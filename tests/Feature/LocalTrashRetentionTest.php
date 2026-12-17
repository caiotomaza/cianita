<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notes\TrashRetention;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LocalTrashRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_vault_delete_restore_and_expiry_are_owner_only(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $outsider = User::factory()->create(['is_instance_admin' => true]);
        $vault = $this->actingAs($owner)->postJson('/api/vaults', ['name' => 'Privado'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => 'original'])->assertCreated()->json('data.id');
        $this->actingAs($outsider)->deleteJson("/api/vaults/$vault")->assertNotFound();
        $this->actingAs($owner)->deleteJson("/api/vaults/$vault")->assertOk();
        $this->getJson('/api/vaults')->assertJsonCount(0, 'data');
        $this->getJson("/api/vaults/$vault/notes/$note")->assertNotFound();
        $this->getJson('/api/space/trash')->assertJsonPath('deleted_vaults.0.id', $vault);
        $this->actingAs($outsider)->postJson("/api/vaults/$vault/restore")->assertNotFound();
        $this->actingAs($owner)->postJson("/api/vaults/$vault/restore")->assertOk();
        $this->getJson("/api/vaults/$vault/notes/$note")->assertJsonPath('data.body', 'original');
        $this->deleteJson("/api/vaults/$vault")->assertOk();
        $this->travel(30)->days();
        $this->postJson("/api/vaults/$vault/restore")->assertStatus(410);
        $this->getJson('/api/space/trash')->assertJsonCount(0, 'deleted_vaults');
        // Uma chamada interna não pode contornar o gate de manutenção.
        config(['trash.auto_purge' => false]);
        try {
            app(TrashRetention::class)->purge();
            $this->fail('Limpeza física executada com guard desabilitado.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(503, $error->getStatusCode());
        }
        $this->assertDatabaseHas('notes', ['id' => $note]);
        config(['trash.auto_purge' => true]); // somente fixture descartável
        $this->assertSame(0, app(TrashRetention::class)->purge()['deferred']);
        $this->assertDatabaseMissing('notes', ['id' => $note]);
        $this->assertDatabaseMissing('note_revisions', ['note_id' => $note]);
        $this->assertDatabaseCount('trash_file_cleanup', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, app(TrashRetention::class)->purge()['removed']);
    }

    public function test_folder_restore_preserves_previously_deleted_notes(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $vault = $this->actingAs($owner)->postJson('/api/vaults', ['name' => 'Cofre'])->assertCreated()->json('data.id');
        $base = "/api/vaults/$vault";
        $folder = $this->postJson("$base/folders", ['folder_name' => 'Raiz', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $child = $this->postJson("$base/folders", ['folder_name' => 'Filho', 'parent_id' => $folder, 'tree_version' => 1])->assertCreated()->json('data.id');
        $old = $this->postJson("$base/notes", ['title' => 'Antiga', 'body' => 'antiga', 'folder_id' => $child])->assertCreated()->json('data.id');
        $active = $this->postJson("$base/notes", ['title' => 'Ativa', 'body' => 'original', 'folder_id' => $child])->assertCreated()->json('data.id');
        $this->deleteJson("$base/notes/$old", ['version' => 1])->assertOk();
        $this->postJson("$base/folders/$folder/actions/archive", ['version' => 1, 'tree_version' => 2])->assertOk();
        $this->getJson("$base/notes")->assertJsonCount(0, 'data');
        $this->postJson("$base/folders/$folder/actions/restore", ['version' => 2, 'tree_version' => 3])->assertOk();
        $this->getJson("$base/notes/$active")->assertJsonPath('data.body', 'original');
        $this->assertNotNull(DB::table('notes')->where('id', $old)->value('deleted_at'));
    }
    public function test_global_trash_mixed_items_restore_original_path_and_scope_empty(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create(['is_instance_admin' => true]);
        $base = '/api/vaults/';
        $vault = $this->actingAs($owner)->postJson('/api/vaults', ['name' => 'Cofre'])->assertCreated()->json('data.id');
        $folder = $this->postJson("$base$vault/folders", ['folder_name' => 'Origem', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $note = $this->postJson("$base$vault/notes", ['title' => 'Arquivo', 'body' => 'original', 'folder_id' => $folder])->assertCreated()->json('data.id');
        $this->deleteJson("$base$vault/notes/$note", ['version' => 1])->assertOk();
        $trashVault = $this->postJson('/api/vaults', ['name' => 'Outro cofre'])->assertCreated()->json('data.id');
        $this->deleteJson("$base$trashVault")->assertOk();
        $items = $this->getJson('/api/space/trash')->assertOk()->assertJsonCount(2, 'items')->json('items');
        $file = collect($items)->firstWhere('kind', 'file');
        $this->assertSame('Cofre / Origem', $file['original_location']);
        $this->postJson('/api/space/trash/empty', ['confirm' => true])->assertStatus(503);
        $this->postJson("$base$vault/notes/$note/restore", ['version' => $file['version']])->assertOk();
        $this->assertDatabaseHas('notes', ['id' => $note, 'folder_id' => $folder, 'deleted_at' => null]);
        $tree = $this->getJson("$base$vault/folders")->assertOk()->json('data');
        $move = ['parent_id' => null, 'tree_version' => $tree['tree_version'], 'version' => $file['version'] + 1];
        $this->postJson("$base$vault/folders/notes/$note/move", $move)->assertOk()->assertJsonPath('data.preview.to', 'Raiz');
        $this->postJson("$base$vault/folders/notes/$note/move", $move + ['confirm' => true])->assertOk();
        $this->assertDatabaseHas('notes', ['id' => $note, 'folder_id' => null, 'deleted_at' => null]);
        $otherVault = $this->actingAs($other)->postJson('/api/vaults', ['name' => 'Privado'])->assertCreated()->json('data.id');
        $this->deleteJson("$base$otherVault")->assertOk();
        config(['trash.auto_purge' => true]); // somente banco sintético do teste
        $this->actingAs($owner)->postJson('/api/space/trash/empty', ['confirm' => false])->assertUnprocessable();
        $this->postJson('/api/space/trash/empty', ['confirm' => true])->assertOk()->assertJsonPath('deferred', 0);
        $this->assertNotNull(DB::table('vaults')->where('id', $trashVault)->value('purged_at'));
        $this->assertNull(DB::table('vaults')->where('id', $otherVault)->value('purged_at'));
        $this->assertDatabaseHas('notes', ['id' => $note, 'deleted_at' => null]);
    }

    public function test_trash_cursor_lists_beyond_first_page_without_duplicates(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        for ($i = 0; $i < 101; $i++) {
            $vault = \App\Models\Vault::query()->create(['name' => 'Cofre '.$i, 'owner_id' => $owner->id]);
            $vault->delete();
        }
        $page = $this->getJson('/api/space/trash')->assertOk()->assertJsonCount(100, 'items')->json();
        $this->assertNotNull($page['next_cursor']);
        $next = $this->getJson('/api/space/trash?cursor='.urlencode($page['next_cursor']))->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('next_cursor', null)->json();
        $this->assertNotContains($next['items'][0]['id'], array_column($page['items'], 'id'));
        $this->getJson('/api/space/trash?cursor=invalid')->assertUnprocessable();
    }
}
