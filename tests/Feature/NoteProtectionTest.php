<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Identity\GrantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class NoteProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $vault = $this->postJson('/api/vaults', ['name' => 'Laboratório'])->assertCreated()->json('data.id');
        $note = $this->postJson("/api/vaults/$vault/notes", ['title' => 'Nota sintética', 'body' => 'Texto reservado sintético'])->assertCreated()->json('data.id');
        return [$owner, $vault, $note, "/api/vaults/$vault/notes/$note"];
    }

    public function test_history_records_committed_actor_and_base_version_only_for_owner(): void
    {
        [$owner, $vault, $note, $url] = $this->fixture();
        $editor = User::factory()->create();
        app(GrantService::class)->issue($owner, $vault, null, $editor->id, null, 'editor');
        $this->actingAs($editor)->putJson($url, ['title' => 'Nota sintética', 'body' => 'Edição sintética', 'version' => 1])->assertOk();
        $this->getJson("$url/history")->assertForbidden();
        $this->actingAs($owner)->getJson("$url/history")->assertOk()
            ->assertJsonPath('data.revisions.0.actor_id', $editor->id)
            ->assertJsonPath('data.revisions.0.base_version', 1)
            ->assertJsonPath('data.revisions.0.operation', 'update')
            ->assertJsonPath('data.revisions.1.actor_id', $owner->id)
            ->assertJsonPath('data.revisions.1.base_version', 0)
            ->assertJsonStructure(['data' => ['revisions' => [['updated_at']]]]);
        $this->postJson("$url/protection", ['kind' => 'password', 'enabled' => true, 'version' => 2, 'password' => 'password'])->assertOk();
        $this->getJson("$url/history")->assertStatus(423);
    }

    public function test_edit_lock_preserves_reading_and_denies_write_even_through_api(): void
    {
        [$owner, $vault, $note, $url] = $this->fixture();
        $this->postJson("$url/protection", ['kind' => 'edit', 'enabled' => true, 'version' => 1])->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($url)->assertOk()->assertJsonPath('data.can_edit', false)->assertJsonPath('data.body', 'Texto reservado sintético');
        $this->postJson("$url/preview", [])->assertOk();
        $this->postJson("$url/preview", ['body' => 'Rascunho'])->assertStatus(423);
        $this->putJson($url, ['title' => 'Mudança', 'body' => 'Mudança', 'version' => 2])->assertStatus(423);
        $this->postJson("$url/protection", ['kind' => 'edit', 'enabled' => false, 'version' => 1])->assertConflict();
        $this->postJson("$url/protection", ['kind' => 'edit', 'enabled' => false, 'version' => 2])->assertOk()->assertJsonPath('data.version', 3);
        $this->putJson($url, ['title' => 'Nota sintética', 'body' => 'Mudança', 'version' => 3])->assertOk()->assertJsonPath('data.version', 4);
    }

    public function test_password_lock_blocks_direct_and_derived_reads_and_requires_owner_password(): void
    {
        [$owner, $vault, $note, $url] = $this->fixture();
        $editor = User::factory()->create();
        $outsider = User::factory()->create(['is_instance_admin' => true]);
        app(GrantService::class)->issue($owner, $vault, null, $editor->id, null, 'editor');
        $revision = $this->getJson("$url/history")->assertOk()->json('data.revisions.0.id');
        $this->postJson("$url/protection", ['kind' => 'password', 'enabled' => true, 'version' => 1, 'password' => 'errada'])->assertUnprocessable();
        $this->postJson("$url/protection", ['kind' => 'password', 'enabled' => true, 'version' => 1, 'password' => 'password'])->assertOk()->assertJsonPath('data.password_locked', true);
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', '')->assertJsonPath('data.can_edit', false)->assertJsonMissingPath('data.revision_id');
        $this->postJson("$url/preview", [])->assertStatus(423);
        $this->getJson("$url/history/$revision")->assertStatus(423);
        $this->getJson("$url/references")->assertStatus(423);
        $this->get("/vaults/$vault/notes/$note/download")->assertStatus(423);
        $this->get("/vaults/$vault/export-markdown")->assertStatus(423);
        $this->postJson("/api/vaults/$vault/search", ['query' => 'reservado'])->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/vaults/$vault/graph")->assertOk()->assertJsonCount(0, 'data.nodes');
        $this->actingAs($editor)->getJson($url)->assertOk()->assertJsonPath('data.body', '');
        $this->postJson("$url/protection", ['kind' => 'password', 'enabled' => false, 'version' => 2, 'password' => 'password'])->assertForbidden();
        $this->putJson($url, ['title' => 'Mudança', 'body' => 'Mudança', 'version' => 2])->assertStatus(423);
        $this->actingAs($outsider)->getJson($url)->assertForbidden();
        $this->actingAs($owner)->postJson("$url/protection", ['kind' => 'password', 'enabled' => false, 'version' => 2, 'password' => 'errada'])->assertUnprocessable();
        $this->postJson("$url/protection", ['kind' => 'password', 'enabled' => false, 'version' => 2, 'password' => 'password'])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', 'Texto reservado sintético');
    }
}
