<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Identity\GrantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonalSpaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_usage_counts_confirmed_bytes_and_history_of_owned_vaults_only(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Privado'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota', 'body' => 'abc'])->assertCreated()->json('data.id');
        $this->putJson("/api/vaults/$vault/notes/$note", ['title' => 'Nota', 'body' => 'é', 'version' => 1])->assertOk();
        $this->deleteJson("/api/vaults/$vault/notes/$note", ['version' => 2])->assertOk();
        $this->getJson('/api/space/usage')->assertOk()->assertJsonPath('data.vaults', 1)
            ->assertJsonPath('data.notes', 1)->assertJsonPath('data.revisions', 2)
            ->assertJsonPath('data.markdown_bytes', 5)->assertJsonPath('data.measurement_complete', true)
            ->assertJsonPath('data.by_vault.0.id', $vault)->assertJsonPath('data.by_vault.0.markdown_bytes', 5)
            ->assertJsonPath('data.by_vault.0.total_objects', 2)->assertJsonPath('data.by_vault.0.measurement_complete', true);
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $this->actingAs($reader)->getJson('/api/space/usage')->assertOk()->assertJsonPath('data.markdown_bytes', 0)
            ->assertJsonPath('data.notes', 0)->assertJsonPath('data.revisions', 0)->assertJsonCount(0, 'data.by_vault');
    }

    public function test_trash_is_authorized_and_restore_reuses_version_contract(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $outsider = User::factory()->create(['is_instance_admin' => true]);
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Privado'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Arquivada', 'body' => 'Preservar'])->assertCreated()->json('data.id');
        $this->deleteJson("/api/vaults/$vault/notes/$note", ['version' => 1])->assertOk();
        $this->getJson('/api/space/trash')->assertOk()->assertJsonPath('data.0.id', $note)->assertJsonPath('data.0.can_restore', true);
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $this->actingAs($reader)->getJson('/api/space/trash')->assertOk()->assertJsonPath('data.0.can_restore', false);
        $this->postJson("/api/vaults/$vault/notes/$note/restore", ['version' => 2])->assertForbidden();
        $this->actingAs($outsider)->getJson('/api/space/trash')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($owner)->postJson("/api/vaults/$vault/notes/$note/restore", ['version' => 2])->assertOk();
        $this->getJson('/api/space/trash')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/vaults/$vault/notes/$note")->assertOk()->assertJsonPath('data.body', 'Preservar');
    }
    public function test_archived_folders_are_listed_for_owner_only_and_restore_uses_tree_version(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Cofre'])->assertCreated()->json('data.id');
        $folder = $this->postJson("/api/vaults/$vault/folders", ['folder_name' => 'Pasta antiga', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $this->postJson("/api/vaults/$vault/folders/$folder/actions/archive", ['version' => 1, 'tree_version' => 1])->assertOk();
        $entry = $this->getJson('/api/space/trash')->assertOk()->assertJsonPath('archived_folders.0.id', $folder)->json('archived_folders.0');
        app(GrantService::class)->issue($owner, $vault, null, $reader->id, null, 'viewer');
        $this->actingAs($reader)->getJson('/api/space/trash')->assertOk()->assertJsonCount(0, 'archived_folders');
        $this->actingAs($owner)->postJson("/api/vaults/$vault/folders/$folder/actions/restore", ['version' => $entry['version'], 'tree_version' => 2])->assertOk();
        $this->getJson('/api/space/trash')->assertOk()->assertJsonCount(0, 'archived_folders');
    }
}
