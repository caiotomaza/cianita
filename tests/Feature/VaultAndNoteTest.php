<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use App\Models\Vault;
use App\Policies\VaultPolicy;
use App\Support\Experimental\Integrations\ApiTokenCandidate;
use App\Support\Experimental\Integrations\WebhookCandidate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VaultAndNoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_unauthenticated_api_requests_are_rejected(): void
    {
        // R39: primeiro usuário se torna admin, depois requisições não autenticadas são rejeitadas
        User::factory()->create(['is_instance_admin' => true, 'is_active' => true]);
        $this->getJson('/api/vaults')->assertUnauthorized();
    }

    public function test_owner_can_create_vault_and_markdown_note(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $vaultId = $this->postJson('/api/vaults', ['name' => 'Pessoal'])
            ->assertCreated()->json('data.id');

        $response = $this->postJson('/api/vaults/'.$vaultId.'/notes', [
            'title' => 'Primeira nota', 'body' => '# Meu conhecimento',
        ])->assertCreated();

        $noteId = $response->json('data.id');
        $path = Note::findOrFail($noteId)->revision->storagePath();
        Storage::disk('local')->assertExists($path);
        $this->assertSame(
            '# Meu conhecimento',
            Storage::disk('local')->get($path),
        );

        $this->getJson('/api/vaults/'.$vaultId.'/notes/'.$noteId)
            ->assertOk()->assertJsonPath('data.body', '# Meu conhecimento');
    }

    public function test_private_note_api_is_not_cached_by_http_intermediaries(): void
    {
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);

        $this->actingAs($owner);
        $noteId = $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Segredo', 'body' => 'Conteudo privado',
        ])->assertCreated()->json('data.id');

        $response = $this->getJson('/api/vaults/'.$vault->id.'/notes/'.$noteId)
            ->assertOk()->assertJsonPath('data.body', 'Conteudo privado');

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function test_other_users_cannot_read_or_modify_private_vaults(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);

        $this->actingAs($intruder);
        $this->getJson('/api/vaults')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertForbidden();
        $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Intrusao', 'body' => 'Nao',
        ])->assertForbidden();
    }

    public function test_viewer_may_read_but_cannot_edit(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Compartilhado', 'owner_id' => $owner->id]);
        $vault->members()->attach($viewer->id, ['role' => 'viewer']);

        $this->actingAs($viewer);
        $this->getJson('/api/vaults')->assertOk()
            ->assertJsonPath('data.0.can_edit', false);
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertOk();
        $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Nao permitido',
        ])->assertForbidden();
    }

    public function test_editor_can_modify_a_shared_vault(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Equipe', 'owner_id' => $owner->id]);
        $vault->members()->attach($editor->id, ['role' => 'editor']);

        $this->actingAs($editor);
        $this->getJson('/api/vaults')->assertOk()
            ->assertJsonPath('data.0.can_edit', true);
        $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Nota da equipe', 'body' => '',
        ])->assertCreated();
    }

    public function test_invalid_membership_roles_do_not_grant_visibility_or_content_access(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);

        $this->actingAs($owner);
        $base = '/api/vaults/'.$vault->id.'/notes';
        $note = $this->postJson($base, ['title' => 'Sintetico', 'body' => 'Corpo sintetico'])
            ->assertCreated()->json('data.id');

        $this->actingAs($member);
        foreach (['admin', 'owner', 'manager', 'member', 'unknown', '', 'EDITOR', 'viewer '] as $role) {
            $vault->members()->sync([$member->id => ['role' => $role]]);
            $this->getJson('/api/vaults')->assertOk()->assertJsonCount(0, 'data');
            $this->getJson($base)->assertForbidden();
            $this->getJson($base.'/'.$note)->assertForbidden();
            $this->putJson($base.'/'.$note, ['title' => 'Nao', 'body' => 'Nao', 'version' => 1])->assertForbidden();
        }

        $this->assertSame(1, Note::findOrFail($note)->version);
        $this->assertSame('Corpo sintetico', Storage::disk('local')->get(Note::findOrFail($note)->revision->storagePath()));
    }

    public function test_membership_revocation_is_effective_in_subsequent_requests(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Compartilhado', 'owner_id' => $owner->id]);
        $vault->members()->attach($member->id, ['role' => 'editor']);
        $base = '/api/vaults/'.$vault->id.'/notes';

        $this->actingAs($member);
        $note = $this->postJson($base, ['title' => 'Sintetico', 'body' => 'Corpo'])
            ->assertCreated()->json('data.id');
        $this->getJson($base.'/'.$note)->assertOk();

        $vault->members()->updateExistingPivot($member->id, ['role' => 'viewer']);
        $this->getJson($base.'/'.$note)->assertOk();
        $this->putJson($base.'/'.$note, ['title' => 'Nao', 'version' => 1])->assertForbidden();

        $vault->members()->detach($member->id);
        $this->getJson('/api/vaults')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($base.'/'.$note)->assertForbidden();
        $this->assertSame(1, Note::findOrFail($note)->version);
    }

    public function test_owner_id_remains_authoritative_even_with_invalid_redundant_membership(): void
    {
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Pessoal', 'owner_id' => $owner->id]);
        $vault->members()->attach($owner->id, ['role' => 'unknown']);

        $this->actingAs($owner);
        $this->getJson('/api/vaults')->assertOk()->assertJsonPath('data.0.can_edit', true);
        $this->postJson('/api/vaults/'.$vault->id.'/notes', ['title' => 'Sintetico'])->assertCreated();
    }

    public function test_note_lookup_does_not_disclose_existence_before_vault_authorization(): void
    {
        config(['app.debug' => false]);
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $otherVault = Vault::query()->create(['name' => 'Outro', 'owner_id' => $outsider->id]);
        $base = '/api/vaults/'.$vault->id.'/notes';
        $otherBase = '/api/vaults/'.$otherVault->id.'/notes';
        $this->actingAs($owner);
        $id = $this->postJson($base, ['title' => 'Sintetico', 'body' => 'Corpo'])
            ->assertCreated()->json('data.id');
        $record = Note::findOrFail($id);
        $path = $record->revision->storagePath();
        $hash = hash('sha256', Storage::disk('local')->get($path));
        $missing = (string) Str::uuid();

        $this->actingAs($outsider);
        foreach ([$id, $missing, 'uuid-invalido'] as $reference) {
            $url = $base.'/'.$reference;
            $this->getJson($url)->assertForbidden();
            $this->putJson($url, ['title' => 'Nao', 'version' => 1])->assertForbidden();
            $this->deleteJson($url, ['version' => 1])->assertForbidden();
            $this->postJson($url.'/restore', ['version' => 1])->assertForbidden();
        }

        foreach ([$id, $missing, 'uuid-invalido'] as $reference) {
            $url = $otherBase.'/'.$reference;
            $this->getJson($url)->assertNotFound();
            $this->putJson($url, ['title' => 'Nao', 'version' => 1])->assertNotFound();
            $this->deleteJson($url, ['version' => 1])->assertNotFound();
            $this->postJson($url.'/restore', ['version' => 1])->assertNotFound();
        }

        $this->assertSame(1, Note::findOrFail($id)->version);
        $this->assertSame($hash, hash('sha256', Storage::disk('local')->get($path)));
    }

    public function test_viewer_cannot_probe_mutation_endpoints_and_archived_note_stays_private(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $vault->members()->attach($viewer->id, ['role' => 'viewer']);
        $base = '/api/vaults/'.$vault->id.'/notes';

        $this->actingAs($owner);
        $id = $this->postJson($base, ['title' => 'Sintetico', 'body' => 'Corpo'])
            ->assertCreated()->json('data.id');
        $url = $base.'/'.$id;
        $this->actingAs($viewer);
        $this->getJson($url)->assertOk();
        foreach ([$id, (string) Str::uuid()] as $reference) {
            $target = $base.'/'.$reference;
            $this->putJson($target, ['title' => 'Nao', 'version' => 1])->assertForbidden();
            $this->deleteJson($target, ['version' => 1])->assertForbidden();
            $this->postJson($target.'/restore', ['version' => 1])->assertForbidden();
        }

        $this->actingAs($owner);
        $this->deleteJson($url, ['version' => 1])->assertOk();
        $this->actingAs($viewer);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/restore', ['version' => 2])->assertForbidden();
        $vault->members()->detach($viewer->id);
        $this->getJson($url)->assertForbidden();
        $this->assertSoftDeleted('notes', ['id' => $id]);

        $this->actingAs($owner);
        $this->postJson($url.'/restore', ['version' => 2])->assertOk()->assertJsonPath('data.version', 3);
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', 'Corpo');
    }

    public function test_shared_vault_listing_only_describes_current_effective_access(): void
    {
        $actor = User::factory()->create();
        $owner = User::factory()->create();
        $own = Vault::query()->create(['name' => 'A proprio', 'owner_id' => $actor->id]);
        $shared = Vault::query()->create(['name' => 'B compartilhado', 'owner_id' => $owner->id]);
        $hidden = Vault::query()->create(['name' => 'C privado', 'owner_id' => $owner->id]);
        $shared->members()->attach($actor->id, ['role' => 'editor']);
        $hidden->members()->attach($actor->id, ['role' => 'admin']);

        $this->actingAs($actor);
        $response = $this->getJson('/api/vaults')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.access_origin', 'owned')
            ->assertJsonPath('data.0.access_role', 'owner')
            ->assertJsonPath('data.0.can_edit', true)
            ->assertJsonPath('data.1.id', $shared->id)
            ->assertJsonPath('data.1.access_origin', 'direct')
            ->assertJsonPath('data.1.access_role', 'editor')
            ->assertJsonPath('data.1.can_edit', true)
            ->assertJsonMissing(['id' => $hidden->id, 'name' => $hidden->name]);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertArrayNotHasKey('members', $response->json('data.1'));

        $shared->members()->updateExistingPivot($actor->id, ['role' => 'viewer']);
        $this->getJson('/api/vaults')->assertOk()
            ->assertJsonPath('data.1.access_role', 'viewer')
            ->assertJsonPath('data.1.can_edit', false);
        $shared->members()->detach($actor->id);
        $this->getJson('/api/vaults')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/vaults/'.$shared->id.'/notes')->assertForbidden();

        $this->postJson('/api/vaults', ['name' => 'Novo'])->assertCreated()
            ->assertJsonPath('data.access_origin', 'owned')
            ->assertJsonPath('data.access_role', 'owner')
            ->assertJsonPath('data.can_edit', true);
    }

    public function test_workspace_identity_is_private_and_tracks_authenticated_account(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->withoutVite();

        $this->actingAs($first);
        $page = $this->get('/')->assertOk()->assertSee('name="cianita-account" content="'.$first->id.'"', false);
        $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
        $this->getJson('/api/vaults')->assertOk()->assertHeader('X-Cianita-Account', (string) $first->id);

        $this->actingAs($second);
        $this->getJson('/api/vaults')->assertOk()->assertHeader('X-Cianita-Account', (string) $second->id);
    }

    public function test_portuguese_validation_for_current_vault_and_note_fields(): void
    {
        app()->setLocale('pt_BR');
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Sintetico', 'owner_id' => $owner->id]);
        $this->actingAs($owner);

        $this->postJson('/api/vaults', [])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'O campo nome é obrigatório.');
        $this->postJson('/api/vaults/'.$vault->id.'/notes', ['title' => str_repeat('a', 181)])
            ->assertUnprocessable()->assertJsonPath('errors.title.0', 'O campo título não deve ter mais que 180 caracteres.');
    }

    public function test_stale_version_is_rejected_without_overwriting_file(): void
    {
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Testes', 'owner_id' => $owner->id]);
        $this->actingAs($owner);
        $noteId = $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Original', 'body' => 'Primeira versao',
        ])->assertCreated()->json('data.id');
        $url = '/api/vaults/'.$vault->id.'/notes/'.$noteId;

        $this->putJson($url, [
            'title' => 'Editada', 'body' => 'Segunda versao', 'version' => 1,
        ])->assertOk()->assertJsonPath('data.version', 2);

        $this->putJson($url, [
            'title' => 'Antiga', 'body' => 'Conteudo perdido', 'version' => 1,
        ])->assertStatus(409);

        $this->assertSame(
            'Segunda versao',
            Storage::disk('local')->get(Note::findOrFail($noteId)->revision->storagePath()),
        );
    }

    public function test_soft_delete_preserves_markdown_for_recovery(): void
    {
        $user = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Arquivo', 'owner_id' => $user->id]);
        $this->actingAs($user);
        $noteId = $this->postJson('/api/vaults/'.$vault->id.'/notes', [
            'title' => 'Arquivar', 'body' => 'Nao destruir',
        ])->assertCreated()->json('data.id');

        $this->deleteJson('/api/vaults/'.$vault->id.'/notes/'.$noteId, ['version' => 1])->assertOk();
        $this->assertSoftDeleted('notes', ['id' => $noteId]);
        Storage::disk('local')->assertExists(Note::withTrashed()->findOrFail($noteId)->revision->storagePath());
        $this->getJson('/api/vaults/'.$vault->id.'/notes/'.$noteId)->assertNotFound();
    }

    public function test_markdown_http_preserves_exact_source_and_prior_revision(): void
    {
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $this->actingAs($owner);
        $source = "  \r\n---\r\nnome: Café\r\n---\r\n\r\n    código 😀\r\nCafe\u{0301}  \r\n\r\n";
        $base = '/api/vaults/'.$vault->id.'/notes';
        $id = $this->postJson($base, ['title' => '  Sintetico  ', 'body' => $source])
            ->assertCreated()->assertJsonPath('data.title', 'Sintetico')->json('data.id');
        $url = $base.'/'.$id;
        $first = Note::findOrFail($id)->revision;
        $this->assertSame($source, Storage::disk('local')->get($first->storagePath()));
        $this->assertSame(hash('sha256', $source), $first->sha256);
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', $source);

        $next = " \t\r\n";
        $this->putJson($url, ['title' => '  Sintetico  ', 'body' => $next, 'version' => 1])
            ->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.title', 'Sintetico');
        $current = Note::findOrFail($id)->revision;
        $this->assertSame($next, Storage::disk('local')->get($current->storagePath()));
        $this->assertSame(hash('sha256', $next), $current->sha256);
        $this->assertSame($source, Storage::disk('local')->get($first->storagePath()));
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', $next);

        $this->putJson($url, ['title' => 'Sintetico', 'body' => '', 'version' => 2])
            ->assertOk()->assertJsonPath('data.version', 3);
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', '');
        $this->putJson($url, ['title' => '   ', 'body' => 'Nao gravar', 'version' => 3])
            ->assertUnprocessable();
        $this->getJson($url)->assertOk()->assertJsonPath('data.body', '');
    }

    public function test_candidate_token_cannot_override_current_vault_policy_after_revocation(): void
    {
        $owner = User::factory()->create();
        $actor = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Sintetico', 'owner_id' => $owner->id]);
        $other = Vault::query()->create(['name' => 'Outro', 'owner_id' => $owner->id]);
        $vault->members()->attach($actor->id, ['role' => 'editor']);
        $raw = str_repeat('a', 64);
        $token = ApiTokenCandidate::fromRecord(ApiTokenCandidate::digest($raw), $actor->id, $vault->id, null, ['read', 'write'], 100, 200);
        $policy = new VaultPolicy;
        $capabilities = static function (Vault $target) use ($actor, $policy): array {
            return array_merge($policy->view($actor, $target) ? ['read'] : [], $policy->update($actor, $target) ? ['write'] : []);
        };
        $this->assertTrue($token->permits($raw, $actor->id, $vault->id, null, 'write', 150, true, false, $capabilities($vault)));
        $this->assertFalse($token->permits($raw, $actor->id, $other->id, null, 'read', 150, true, false, $capabilities($other)));
        $vault->members()->updateExistingPivot($actor->id, ['role' => 'viewer']);
        $this->assertFalse($token->permits($raw, $actor->id, $vault->id, null, 'write', 150, true, false, $capabilities($vault)));
        $this->assertTrue($token->permits($raw, $actor->id, $vault->id, null, 'read', 150, true, false, $capabilities($vault)));
        $this->assertSame(10, WebhookCandidate::retryDelay(1, 3, 10, 30, $policy->view($actor, $vault), true));
        $vault->members()->detach($actor->id);
        $this->assertNull(WebhookCandidate::retryDelay(1, 3, 10, 30, $policy->view($actor, $vault), true));
        $this->assertFalse($token->permits($raw, $actor->id, $vault->id, null, 'read', 150, true, false, $capabilities($vault)));
        $this->actingAs($actor)->getJson('/api/v1/vaults/'.$vault->id.'/notes')->assertNotFound();
    }
}
