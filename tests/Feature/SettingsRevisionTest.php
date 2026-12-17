<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Identity\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SettingsRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_instance_admin' => true]);
    }

    public function test_first_account_and_username_login(): void
    {
        $data = ['name' => 'Teste', 'username' => 'synthetic', 'email' => 'teste@example.invalid',
            'password' => 'senha-valida-001', 'password_confirmation' => 'senha-valida-001'];
        $this->post('/inicializacao', $data)->assertRedirect('/login');
        $this->assertTrue(User::first()->is_instance_admin);
        $this->actingAs(User::first());
        $this->getJson('/api/settings/directory')->assertOk()->assertJsonCount(1, 'users');
        $this->post('/logout');
        $this->post('/inicializacao', $data)->assertRedirect('/login');
        $this->post('/login', ['login' => 'SYNTHETIC', 'password' => $data['password']])->assertRedirect('/');
        $this->assertNotNull(User::first()->last_login_at);
        $this->postJson('/api/account/codes')->assertOk()->assertJsonCount(6, 'codes');
        $this->postJson('/api/account/codes')->assertForbidden();
    }

    public function test_restrictions_apply_to_routes_and_help(): void
    {
        $this->withoutVite();
        $admin = $this->admin();
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertDontSee('Como configurar o Gmail?');
        foreach (['directory', 'mail', 'avatar/'.$admin->id] as $path) {
            $this->getJson('/api/settings/'.$path)->assertForbidden();
        }
        $this->postJson('/api/settings/accounts/'.$admin->id.'/codes', ['confirm' => true])->assertForbidden();
        $this->putJson('/api/settings/groups/1', ['name' => 'Teste'])->assertForbidden();
        $this->actingAs($admin)->get('/')->assertSee('Como configurar o Gmail?');
        $this->getJson('/api/settings/directory')->assertOk()->assertJsonMissingPath('users.0.password')
            ->assertJsonMissingPath('users.0.recovery_digests');
        $url = '/api/settings/accounts/'.$user->id;
        $data = ['name' => 'Pessoa', 'username' => 'pessoa', 'email' => 'nova@example.invalid'];
        $this->putJson($url, $data + ['password' => 'vazamento'])->assertUnprocessable();
        $this->putJson($url, $data + ['is_instance_admin' => true])->assertUnprocessable();
        $this->putJson($url, $data)->assertOk();
        $this->assertSame('pessoa', $user->fresh()->username);
        $this->postJson($url.'/delete', ['confirm' => true])->assertOk();
        $this->assertFalse($user->fresh()->is_active);
        $this->getJson('/api/settings/directory')->assertJsonCount(1, 'users');
        $this->postJson($url.'/reactivate', ['confirm' => true])->assertConflict();
    }

    public function test_reset_requires_confirmation_and_blocks_data_until_change(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $url = '/api/settings/accounts/'.$user->id.'/reset';
        $this->actingAs($admin)->postJson($url)->assertUnprocessable();
        $this->assertFalse($user->fresh()->password_required);
        $this->postJson($url, ['confirm' => true])->assertOk()->assertExactJson(['mail' => 'disabled']);
        $this->assertSame($user->password, $user->fresh()->password);
        $this->actingAs($user->fresh())->getJson('/api/vaults')->assertStatus(423);
        $this->get('/groups')->assertRedirect('/');
        $this->postJson('/api/account/codes', ['current_password' => 'password'])->assertStatus(423);
        $this->getJson('/api/account/state')->assertJsonPath('required', true);
        $data = ['password' => 'nova-senha-1234', 'password_confirmation' => 'nova-senha-1234'];
        $this->postJson('/api/account/password', $data + ['current_password' => 'errada'])->assertUnprocessable();
        $this->postJson('/api/account/password', $data + ['current_password' => 'password'])->assertOk();
        $this->getJson('/api/vaults')->assertOk();
        $this->assertFalse($user->fresh()->password_required);
        $this->assertGreaterThan($user->credential_epoch, $user->fresh()->credential_epoch);
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
    }

    public function test_codes_are_private_rotated_and_consumed_individually(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $old = $this->actingAs($user)->postJson('/api/account/codes', ['current_password' => 'password'])->assertOk()->json('codes');
        $this->actingAs($admin)->postJson('/api/settings/accounts/'.$user->id.'/codes', ['confirm' => true])
            ->assertExactJson(['mail' => null]);
        $this->postJson('/api/account/codes', ['user_id' => $user->id, 'current_password' => 'password'])->assertUnprocessable();
        $this->actingAs($user->fresh())->getJson('/api/account/state')->assertJsonPath('pending', true);
        $codes = $this->postJson('/api/account/codes', ['current_password' => 'password'])->assertOk()->json('codes');
        $this->assertCount(6, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $code);
            $this->assertNotContains($code, $user->fresh()->recovery_digests);
        }
        $this->post('/logout');
        $data = ['email' => $user->email, 'password' => 'recuperada-987', 'password_confirmation' => 'recuperada-987'];
        $this->postJson('/recuperar', $data + ['code' => $old[0]])->assertUnprocessable();
        $this->postJson('/recuperar', $data + ['code' => $codes[0]])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertCount(5, $user->fresh()->recovery_digests);
        $data['password'] = $data['password_confirmation'] = 'outra-senha-987';
        $this->postJson('/recuperar', $data + ['code' => $codes[0]])->assertUnprocessable();
        $this->postJson('/recuperar', $data + ['code' => $codes[1]])->assertRedirect('/login');
        $this->assertCount(4, $user->fresh()->recovery_digests);
    }

    public function test_group_successor_and_last_administrator(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $id = app(GroupService::class)->create($owner, 'Um');
        $url = '/api/settings/groups/'.$id;
        $this->actingAs($this->admin())->putJson($url, ['name' => 'Dois'])->assertOk();
        $this->putJson($url, ['user_id' => $owner->id, 'role' => 'remove'])->assertConflict();
        $this->putJson($url, ['user_id' => $member->id, 'role' => 'admin'])->assertOk();
        $this->assertDatabaseHas('group_memberships', ['user_id' => $member->id, 'co_admin' => true]);
        $this->putJson($url, ['user_id' => $owner->id, 'role' => 'member'])->assertOk();
        $this->assertDatabaseHas('group_memberships', ['user_id' => $member->id, 'role' => 'owner']);
        $this->putJson($url, ['user_id' => $member->id, 'role' => 'remove'])->assertConflict();
        $this->putJson($url, ['user_id' => $owner->id, 'role' => 'transfer'])->assertOk();
        $this->assertDatabaseHas('group_memberships', ['user_id' => $owner->id, 'role' => 'owner']);
    }

    public function test_move_rolls_back_on_invalid_destination_and_preserves_other_groups(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $groups = app(GroupService::class);
        $a = $groups->create($owner, 'Origem');
        $b = $groups->create($owner, 'Destino');
        $c = $groups->create($owner, 'Outro');
        $this->actingAs($this->admin());
        foreach ([$a, $c] as $id) {
            $this->putJson('/api/settings/groups/'.$id, ['user_id' => $user->id, 'role' => 'member'])->assertOk();
        }
        $url = '/api/settings/accounts/'.$user->id.'/move';
        $this->postJson($url, ['from' => $a, 'to' => 999999])->assertNotFound();
        $this->assertDatabaseHas('group_memberships', ['user_id' => $user->id, 'group_id' => $a, 'membership_active' => true]);
        $this->postJson($url, ['from' => $a, 'to' => $b])->assertOk();
        foreach ([$a => false, $b => true, $c => true] as $id => $active) {
            $this->assertDatabaseHas('group_memberships', ['user_id' => $user->id, 'group_id' => $id, 'membership_active' => $active]);
        }
    }

    public function test_mail_secret_is_encrypted_and_never_returned(): void
    {
        $secret = 'abcdefghijklmnop';
        $data = ['sender' => 'teste@example.invalid', 'enabled' => true, 'feedback' => 'feedback@example.invalid',
            'app_password' => $secret, 'current_password' => 'password'];
        $this->actingAs($this->admin())->putJson('/api/settings/mail', $data)->assertOk()->assertDontSee($secret);
        $this->getJson('/api/settings/mail')->assertJsonPath('configured', true)->assertJsonMissingPath('secret')->assertDontSee($secret);
        $this->assertSame($secret, Crypt::decryptString(DB::table('instance_mail')->value('secret')));
        $data['app_password'] = '';
        $data['sender'] = 'outro@example.invalid';
        $this->putJson('/api/settings/mail', $data)->assertUnprocessable();
    }

    public function test_reset_notifies_only_the_target_and_survives_transport_failure(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();
        $this->actingAs($admin)->putJson('/api/settings/mail', [
            'sender' => 'origem@example.invalid', 'enabled' => true, 'feedback' => 'feedback@example.invalid',
            'app_password' => 'abcdefghijklmnop', 'current_password' => 'password',
        ])->assertOk();

        $outbox = app('mail.manager')->build(['transport' => 'array']);
        $url = '/api/settings/accounts/'.$target->id.'/reset';
        Mail::shouldReceive('build')->once()
            ->withArgs(fn ($config) => $config['scheme'] === 'smtps' && $config['host'] === 'smtp.gmail.com'
                && $config['port'] === 465 && $config['verify_peer'] === true)
            ->andReturn($outbox);
        $this->postJson($url, ['confirm' => true])->assertExactJson(['mail' => 'sent']);
        $messages = $outbox->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertSame($target->email, $message->getTo()[0]->getAddress());
        $this->assertCount(1, $message->getTo());
        $this->assertStringNotContainsString('abcdefghijklmnop', $message->getTextBody());
        Mail::shouldReceive('build')->once()->andThrow(new \RuntimeException('Falha simulada'));
        $this->postJson($url, ['confirm' => true])->assertExactJson(['mail' => 'failed']);
        $this->assertTrue($target->fresh()->password_required);
    }
}
