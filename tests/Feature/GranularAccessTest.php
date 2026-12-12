<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Identity\GrantService;
use App\Services\Notes\NoteWriteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class GranularAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_subtree_is_filtered_in_sql_and_journal_rechecks_revocation(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $actor = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Cofre privado', 'owner_id' => $owner->id]);
        $path = "/api/vaults/{$vault->id}";
        $this->actingAs($owner);
        $root = $this->postJson("$path/folders", ['folder_name' => 'Ancestral privado', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $shared = $this->postJson("$path/folders", ['folder_name' => 'Compartilhada', 'parent_id' => $root, 'tree_version' => 1])->assertCreated()->json('data.id');
        $child = $this->postJson("$path/folders", ['folder_name' => 'Filha', 'parent_id' => $shared, 'tree_version' => 2])->assertCreated()->json('data.id');
        $private = $this->postJson("$path/folders", ['folder_name' => 'Irmã privada', 'parent_id' => $root, 'tree_version' => 3])->assertCreated()->json('data.id');
        $hidden = $this->postJson("$path/notes", ['title' => 'Nota privada', 'body' => 'Segredo', 'folder_id' => $private])->assertCreated()->json('data.id');
        $visible = $this->postJson("$path/notes", ['title' => 'Nota visível', 'body' => 'Original', 'folder_id' => $child])->assertCreated()->json('data.id');
        $grants = app(GrantService::class);
        $grant = $grants->issue($owner, $vault->id, $shared, $actor->id, null, 'editor');
        $this->actingAs($actor)->getJson('/api/vaults')->assertOk()->assertJsonPath('data.0.name', 'Pastas compartilhadas')
            ->assertJsonPath('data.0.owner_id', null)->assertJsonPath('data.0.can_edit', false)->assertDontSee('Cofre privado');
        $this->getJson("$path/folders")->assertOk()->assertJsonCount(2, 'data.folders')
            ->assertJsonPath('data.folders.0.parent_id', null)->assertJsonPath('data.folders.1.path', 'Compartilhada/Filha')
            ->assertDontSee('Ancestral privado')->assertDontSee('Irmã privada');
        $this->getJson("$path/notes")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible)->assertDontSee('Nota privada');
        $this->getJson("$path/notes/$hidden")->assertNotFound();
        $this->putJson("$path/notes/$hidden", ['title' => 'Proibido', 'body' => 'x', 'version' => 1])->assertNotFound();
        $this->postJson("$path/notes", ['title' => 'Raiz proibida'])->assertForbidden();
        $this->postJson("$path/notes", ['title' => 'Irmã proibida', 'folder_id' => $private])->assertForbidden();
        $this->postJson("$path/notes", ['title' => 'Permitida', 'folder_id' => $shared])->assertCreated();
        $this->getJson("$path/notes/$visible")->assertOk()->assertJsonPath('data.can_edit', true);
        $this->putJson("$path/notes/$visible", ['title' => 'Nota visível', 'body' => 'Segunda', 'version' => 1])->assertOk();
        $this->actingAs($owner)->postJson("$path/folders/$shared/actions/move", ['version' => 1, 'tree_version' => 4, 'parent_id' => null, 'confirm' => true])->assertConflict();
        $note = $vault->notes()->findOrFail($visible);
        $storage = new NoteWriteService(function (string $point) use ($grants, $grant, $owner, $vault, $shared, $actor): void {
            if ($point === 'after_prepare') {
                $grants->revoke($owner, $vault->id, $grant);
                $grants->issue($owner, $vault->id, $shared, $actor->id, null, 'editor');
            }
        });
        try {
            $storage->write($vault, $note, 'Nota visível', 'Não publicar', 2, $actor, (string) Str::uuid());
            $this->fail('Publicação sobre autorização antiga.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertSame('Segunda', app(NoteWriteService::class)->read($note->fresh()));
        $this->assertDatabaseHas('note_revisions', ['note_id' => $visible, 'status' => 'prepared']);
        $this->assertDatabaseHas('acl_grants', ['id' => $grant, 'role' => 'editor']);
    }

    public function test_group_and_delegation_use_single_origin_and_revoke_descendants(): void
    {
        $owner = User::factory()->create();
        $delegate = User::factory()->create();
        $reader = User::factory()->create();
        $outsider = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Sintético', 'owner_id' => $owner->id]);
        $path = "/api/vaults/{$vault->id}";
        $this->actingAs($owner);
        $folder = $this->postJson("$path/folders", ['folder_name' => 'Pasta', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $grants = app(GrantService::class);
        $parent = $grants->issue($owner, $vault->id, $folder, $delegate->id, null, 'admin', ['share']);
        $grants->issue($owner, $vault->id, null, $delegate->id, null, 'admin', ['import']);
        try {
            $grants->issue($delegate, $vault->id, $folder, $reader->id, null, 'admin', ['import']);
            $this->fail('União de grants elevou delegação.');
        } catch (HttpExceptionInterface $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $child = $grants->issue($delegate, $vault->id, $folder, $reader->id, null, 'viewer');
        $this->assertTrue(AccessResolver::allows($reader, $vault->id, 'read', $folder));
        $this->assertFalse(AccessResolver::allows($reader, $vault->id, 'read'));
        $this->assertFalse(AccessResolver::allows($reader, $vault->id, 'write', $folder));
        $grants->revoke($owner, $vault->id, $parent);
        $this->assertFalse(AccessResolver::allows($reader, $vault->id, 'read', $folder));
        $this->assertNotNull(DB::table('acl_grants')->where('id', $child)->value('revoked_at'));
        $group = $this->postJson('/api/groups', ['name' => 'Grupo sintético'])->assertCreated()->json('data.id');
        $this->postJson("/api/groups/$group/actions/invite", ['email' => $outsider->email])->assertOk();
        $invitation = $this->getJson("/api/groups/$group")->assertOk()->json('data.invitations.0.id');
        $grants->issue($owner, $vault->id, $folder, null, $group, 'viewer');
        $this->assertFalse(AccessResolver::allows($outsider, $vault->id, 'read', $folder));
        $this->actingAs($outsider)->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $invitation, 'decision' => 'accept'])->assertOk();
        $this->assertTrue(AccessResolver::allows($outsider, $vault->id, 'read', $folder));
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/remove", ['target_id' => $outsider->id])->assertOk();
        $this->assertFalse(AccessResolver::allows($outsider, $vault->id, 'read', $folder));
    }

    public function test_sharing_inventory_is_scoped_and_revalidated_after_revocation(): void
    {
        $owner = User::factory()->create();
        $delegate = User::factory()->create();
        $reader = User::factory()->create();
        $legacy = User::factory()->create();
        $outsider = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_instance_admin' => true])->save();
        $vault = Vault::query()->create(['name' => 'Cofre sintético', 'owner_id' => $owner->id]);
        $path = "/api/vaults/{$vault->id}";
        $this->actingAs($owner);
        $root = $this->postJson("$path/folders", ['folder_name' => 'Raiz privada', 'parent_id' => null, 'tree_version' => 0])->assertCreated()->json('data.id');
        $shared = $this->postJson("$path/folders", ['folder_name' => 'Compartilhada', 'parent_id' => $root, 'tree_version' => 1])->assertCreated()->json('data.id');
        $sibling = $this->postJson("$path/folders", ['folder_name' => 'Irmã privada', 'parent_id' => $root, 'tree_version' => 2])->assertCreated()->json('data.id');
        $vault->members()->attach($legacy->id, ['role' => 'viewer']);
        $grants = app(GrantService::class);
        $parent = $grants->issue($owner, $vault->id, $shared, $delegate->id, null, 'admin', ['share']);
        $child = $grants->issue($delegate, $vault->id, $shared, $reader->id, null, 'viewer');
        $grants->issue($owner, $vault->id, $sibling, $outsider->id, null, 'viewer');

        $this->getJson("$path/sharing/$shared")->assertOk()->assertJsonCount(4, 'data.entries')
            ->assertJsonPath('data.entries.1.source', 'legacy')->assertJsonPath('data.entries.1.origin', 'inherited')
            ->assertJsonPath('data.entries.2.grant_id', $parent)->assertJsonPath('data.entries.3.grant_id', $child)
            ->assertDontSee($outsider->name);
        $this->withoutVite()->get("/vaults/{$vault->id}/sharing/$shared")->assertOk()->assertSee('Compartilhamentos');
        $this->actingAs($delegate)->getJson("$path/sharing/$shared")->assertOk()->assertJsonCount(1, 'data.entries')
            ->assertJsonPath('data.coverage', 'issued')->assertJsonPath('data.entries.0.grant_id', $child)
            ->assertDontSee('Raiz privada')->assertDontSee($outsider->name)->assertDontSee($legacy->name);
        $this->getJson("$path/sharing")->assertForbidden();
        $this->getJson("$path/sharing/$sibling")->assertForbidden();
        $this->actingAs($reader)->getJson("$path/sharing/$shared")->assertForbidden();
        $this->actingAs($admin)->getJson("$path/sharing/$shared")->assertForbidden();
        $grants->revoke($owner, $vault->id, $parent);
        $this->actingAs($delegate)->getJson("$path/sharing/$shared")->assertForbidden();
    }
}
