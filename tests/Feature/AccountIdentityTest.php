<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccountService;
use App\Services\Notes\NoteWriteService;
use App\Services\Notes\StorageQuotaService;
use App\Support\LoginSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AccountIdentityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        app(AccountService::class)->grantAdmin($user->email);

        return $user->fresh();
    }

    public function test_account_provisioning_and_space_are_unique_and_no_admin_is_implicit(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/accounts', [
            'name' => 'Conta sintética', 'email' => 'Pessoa@example.invalid', 'password' => 'senha-sintetica', 'password_confirmation' => 'senha-sintetica',
        ])->assertRedirect('/admin/accounts');
        $user = User::query()->where('email', 'pessoa@example.invalid')->firstOrFail();
        $this->assertFalse($user->is_instance_admin);
        $this->assertTrue($user->is_active);
        $this->assertSame($user->id, $user->personalSpace()->firstOrFail()->user_id);
        $this->post('/admin/accounts', [
            'name' => 'Duplicada', 'email' => 'PESSOA@example.invalid', 'password' => 'senha-sintetica', 'password_confirmation' => 'senha-sintetica',
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('personal_spaces', 2);
        $this->put('/admin/accounts/'.$user->id, ['name' => 'Alterada', 'email' => $user->email, 'is_instance_admin' => true])
            ->assertSessionHasErrors('is_instance_admin');
        $this->assertFalse($user->fresh()->is_instance_admin);
    }

    public function test_admin_has_no_implicit_vault_access_and_regular_user_cannot_administer(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $this->withoutVite();
        $this->actingAs($admin)->get('/admin/accounts')->assertOk()->assertSee('Administração da instância')->assertDontSee('Privado');
        $this->actingAs($admin)->getJson('/api/vaults')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertForbidden();
        $this->actingAs($owner)->get('/admin/accounts')->assertForbidden();
        $this->post('/admin/accounts/'.$admin->id.'/deactivate')->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_last_owner_and_self_deactivation_are_refused_without_deleting_data(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $this->actingAs($admin)->post('/admin/accounts/'.$owner->id.'/deactivate')->assertSessionHasErrors('account');
        $this->post('/admin/accounts/'.$admin->id.'/deactivate')->assertSessionHasErrors('account');
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseHas('vaults', ['id' => $vault->id, 'owner_id' => $owner->id]);
    }

    public function test_deactivation_and_reactivation_invalidate_old_session_and_preserve_membership(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Compartilhado', 'owner_id' => $owner->id]);
        $vault->members()->attach($member->id, ['role' => 'editor']);
        $epoch = $vault->fresh()->authorization_epoch;
        $old = $member->credential_epoch;
        $this->actingAs($admin)->post('/admin/accounts/'.$member->id.'/deactivate')->assertRedirect('/admin/accounts');
        $this->assertFalse($member->fresh()->is_active);
        $this->actingAs($member->fresh())->getJson('/api/vaults')->assertUnauthorized();
        $this->actingAs($admin)->post('/admin/accounts/'.$member->id.'/reactivate')->assertRedirect('/admin/accounts');
        $this->assertTrue($member->fresh()->is_active);
        $this->assertGreaterThan($epoch, $vault->fresh()->authorization_epoch);
        $this->assertDatabaseHas('vault_user', ['vault_id' => $vault->id, 'user_id' => $member->id, 'role' => 'editor']);
        $this->actingAs($member->fresh())->withSession([Auth::guard()->getName() => $member->id, 'cianita.credential_epoch' => $old, LoginSession::KEY => LoginSession::issue(false, now()->timestamp)])
            ->getJson('/api/vaults')->assertUnauthorized();
        $this->actingAs($member->fresh())->withSession([Auth::guard()->getName() => $member->id, 'cianita.credential_epoch' => $member->fresh()->credential_epoch, LoginSession::KEY => LoginSession::issue(false, now()->timestamp)])
            ->getJson('/api/vaults')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_transfer_requires_active_existing_editor_and_reauthentication(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['password' => 'senha-sintetica-titular']);
        $editor = User::factory()->create();
        $outsider = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Privado', 'owner_id' => $owner->id]);
        $vault->members()->attach($editor->id, ['role' => 'editor']);
        $path = '/vaults/'.$vault->id.'/transfer';
        $payload = ['recipient_email' => $editor->email, 'password' => 'senha-sintetica-titular', 'confirm_transfer' => '1'];
        $this->actingAs($admin)->post($path, $payload)->assertForbidden();
        $this->actingAs($editor)->post($path, $payload)->assertForbidden();
        $this->actingAs($owner)->post($path, array_replace($payload, ['recipient_email' => $outsider->email]))->assertSessionHasErrors('recipient_email');
        $this->post($path, array_replace($payload, ['password' => 'incorreta']))->assertSessionHasErrors('password');
        $this->post($path, $payload)->assertRedirect('/');
        $this->assertSame($editor->id, $vault->fresh()->owner_id);
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertForbidden();
        $this->actingAs($admin)->post('/admin/accounts/'.$owner->id.'/deactivate')->assertRedirect('/admin/accounts');
        $this->assertFalse($owner->fresh()->is_active);
        $this->actingAs($editor)->getJson('/api/vaults/'.$vault->id.'/notes')->assertOk();
    }

    public function test_recovery_replaces_password_and_revokes_sessions(): void
    {
        $user = User::factory()->create(['password' => 'senha-antiga-sintetica']);
        DB::table('sessions')->insert(['id' => 'synthetic', 'user_id' => $user->id, 'payload' => '', 'last_activity' => 1]);
        app(AccountService::class)->recover($user->email, 'senha-nova-sintetica');
        $this->assertDatabaseMissing('sessions', ['id' => 'synthetic']);
        $this->assertGreaterThan($user->credential_epoch, $user->fresh()->credential_epoch);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'senha-antiga-sintetica'])->assertUnprocessable();
        $this->post('/login', ['email' => $user->email, 'password' => 'senha-nova-sintetica'])->assertRedirect('/');
        $this->getJson('/api/vaults')->assertOk();
    }

    public function test_revocation_between_prepare_and_publication_cannot_resurrect_after_reactivation(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Compartilhado', 'owner_id' => $owner->id]);
        $vault->members()->attach($member->id, ['role' => 'editor']);
        $service = new NoteWriteService(new StorageQuotaService(), function (string $phase) use ($admin, $member): void {
            if ($phase === 'after_prepare') {
                app(AccountService::class)->status($admin, $member->id, false);
                app(AccountService::class)->status($admin, $member->id, true);
            }
        });
        try {
            $service->write($vault, null, 'Título', 'Conteúdo', actor: $member);
            $this->fail('Publicação não pode prosseguir após revogação.');
        } catch (HttpException $error) {
            $this->assertContains($error->getStatusCode(), [403, 409]);
        }
        $this->assertDatabaseHas('notes', ['vault_id' => $vault->id, 'version' => 0, 'revision_id' => null]);
        $this->assertDatabaseHas('note_revisions', ['vault_id' => $vault->id, 'status' => 'prepared']);
    }
}
