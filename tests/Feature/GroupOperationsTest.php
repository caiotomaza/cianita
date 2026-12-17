<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function group(User $owner): int
    {
        return $this->actingAs($owner)->postJson('/api/groups', ['name' => 'Grupo sintético'])
            ->assertCreated()->json('data.id');
    }

    private function invite(User $owner, User $recipient, int $group): string
    {
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/invite", ['email' => $recipient->email])->assertOk();

        $id = DB::table('group_invitations')->where('group_id', $group)->where('recipient_id', $recipient->id)
            ->where('state', 'pending')->sole()->id;
        $this->getJson("/api/groups/$group")->assertOk()->assertJsonFragment(['id' => $id]);

        return $id;
    }

    private function accept(User $recipient, int $group, string $invitation): void
    {
        $this->actingAs($recipient)->postJson("/api/groups/$group/actions/respond", [
            'invitation_id' => $invitation, 'decision' => 'accept',
        ])->assertOk();
    }

    public function test_group_space_and_invitation_are_private_and_do_not_grant_content(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $admin = User::factory()->create();
        app(AccountService::class)->grantAdmin($admin->email);
        $admin = $admin->fresh();
        $group = $this->group($owner);
        $vault = Vault::query()->create(['name' => 'Cofre isolado', 'owner_id' => $owner->id]);
        $this->assertDatabaseHas('collective_spaces', ['group_id' => $group]);
        $this->assertDatabaseHas('group_memberships', ['group_id' => $group, 'user_id' => $owner->id, 'role' => 'owner', 'membership_active' => true]);
        $this->postJson("/api/groups/$group/actions/associate", ['vault_id' => $vault->id])->assertOk();
        $this->assertDatabaseHas('vaults', ['id' => $vault->id, 'collective_space_id' => $group, 'owner_id' => $owner->id]);
        $invitation = $this->invite($owner, $member, $group);
        $this->actingAs($admin)->getJson('/api/groups')->assertJsonCount(0, 'data')->assertJsonCount(0, 'invitations');
        $this->getJson("/api/groups/$group")->assertNotFound();
        $this->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $invitation, 'decision' => 'accept'])->assertNotFound();
        $this->actingAs($member)->getJson('/api/groups')->assertJsonCount(0, 'data')->assertJsonCount(1, 'invitations');
        $this->getJson("/api/groups/$group")->assertNotFound();
        $this->accept($member, $group, $invitation);
        $this->getJson("/api/groups/$group")->assertOk()->assertJsonPath('data.role', 'member')->assertJsonCount(0, 'data.vaults');
        $this->getJson('/api/vaults')->assertJsonCount(0, 'data');
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertForbidden();
        $this->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $invitation, 'decision' => 'accept'])->assertConflict();
        $this->assertDatabaseCount('group_memberships', 2);
        $this->assertDatabaseHas('group_events', ['group_id' => $group, 'action' => 'invite-accepted', 'target_id' => $member->id]);
        $this->withoutVite()->get('/groups')->assertOk()->assertSee('Grupos e espaços coletivos');
    }

    public function test_expiry_decline_revocation_and_cross_group_response_are_terminal(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $group = $this->group($owner);
        $other = $this->group($owner);
        $invitation = $this->invite($owner, $member, $group);
        $this->actingAs($member)->postJson("/api/groups/$other/actions/respond", ['invitation_id' => $invitation, 'decision' => 'accept'])->assertNotFound();
        DB::table('group_invitations')->where('id', $invitation)->update(['expires_at' => now()->subSecond()]);
        $this->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $invitation, 'decision' => 'accept'])->assertConflict();
        $this->assertDatabaseHas('group_invitations', ['id' => $invitation, 'state' => 'expired']);
        $this->assertDatabaseMissing('group_memberships', ['group_id' => $group, 'user_id' => $member->id]);
        $declined = $this->invite($owner, $member, $other);
        $this->actingAs($member)->postJson("/api/groups/$other/actions/respond", ['invitation_id' => $declined, 'decision' => 'decline'])->assertOk();
        $this->postJson("/api/groups/$other/actions/respond", ['invitation_id' => $declined, 'decision' => 'accept'])->assertConflict();
        $this->assertDatabaseHas('group_invitations', ['id' => $declined, 'state' => 'declined']);
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/invite", ['email' => $member->email])->assertOk();
        $revoked = DB::table('group_invitations')->where('group_id', $group)->where('state', 'pending')->value('id');
        $this->postJson("/api/groups/$group/actions/invite", ['email' => $member->email])->assertConflict();
        $this->postJson("/api/groups/$group/actions/revoke-invite", ['invitation_id' => $revoked])->assertOk();
        $this->actingAs($member)->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $revoked, 'decision' => 'accept'])->assertConflict();
        $this->assertDatabaseHas('group_invitations', ['id' => $revoked, 'state' => 'revoked']);
    }

    public function test_manager_has_limited_delegation_and_archive_preserves_membership(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $group = $this->group($owner);
        $this->accept($member, $group, $this->invite($owner, $member, $group));
        $this->actingAs($member)->postJson("/api/groups/$group/actions/rename", ['name' => 'Não'])->assertForbidden();
        $this->postJson("/api/groups/$group/actions/change-role", ['target_id' => $member->id, 'role' => 'manager'])->assertForbidden();
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/change-role", ['target_id' => $member->id, 'role' => 'owner'])->assertUnprocessable();
        $this->postJson("/api/groups/$group/actions/change-role", ['target_id' => $member->id, 'role' => 'manager'])->assertOk();
        $this->actingAs($member)->postJson("/api/groups/$group/actions/rename", ['name' => 'Renomeado'])->assertOk();
        $this->postJson("/api/groups/$group/actions/invite", ['email' => $outsider->email])->assertForbidden();
        $this->postJson("/api/groups/$group/actions/archive")->assertForbidden();
        $pending = $this->invite($owner, $outsider, $group);
        $this->postJson("/api/groups/$group/actions/archive")->assertOk();
        $this->assertDatabaseHas('group_invitations', ['id' => $pending, 'state' => 'revoked']);
        $this->actingAs($member)->getJson("/api/groups/$group")->assertNotFound();
        $this->actingAs($owner)->getJson("/api/groups/$group")->assertOk()->assertJsonPath('data.archived', true);
        $this->postJson("/api/groups/$group/actions/restore")->assertOk();
        $this->actingAs($member)->getJson("/api/groups/$group")->assertOk()->assertJsonPath('data.role', 'manager');
        $this->postJson("/api/groups/$group/actions/leave")->assertOk();
        $this->getJson("/api/groups/$group")->assertNotFound();
        $this->assertDatabaseHas('group_memberships', ['group_id' => $group, 'user_id' => $member->id, 'membership_active' => false]);
    }

    public function test_successor_and_account_deactivation_are_fail_closed(): void
    {
        $owner = User::factory()->create(['password' => 'senha-sintetica-titular']);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create();
        app(AccountService::class)->grantAdmin($admin->email);
        $admin = $admin->fresh();
        $group = $this->group($owner);
        $this->accept($member, $group, $this->invite($owner, $member, $group));
        $this->accept($other, $group, $this->invite($owner, $other, $group));
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/leave")->assertForbidden();
        $this->actingAs($admin)->post('/admin/accounts/'.$owner->id.'/deactivate')->assertSessionHasErrors('account');
        $this->post('/admin/accounts/'.$other->id.'/deactivate')->assertRedirect('/admin/accounts');
        $this->assertDatabaseHas('group_memberships', ['group_id' => $group, 'user_id' => $other->id, 'membership_active' => false]);
        $this->post('/admin/accounts/'.$other->id.'/reactivate')->assertRedirect('/admin/accounts');
        $this->actingAs($other->fresh())->getJson("/api/groups/$group")->assertNotFound();
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/transfer", [
            'target_id' => $member->id, 'password' => 'incorreta', 'confirm_transfer' => true,
        ])->assertUnprocessable();
        $this->postJson("/api/groups/$group/actions/transfer", [
            'target_id' => $member->id, 'password' => 'senha-sintetica-titular', 'confirm_transfer' => true,
        ])->assertOk();
        $this->assertDatabaseHas('group_memberships', ['group_id' => $group, 'user_id' => $member->id, 'role' => 'owner']);
        $this->postJson("/api/groups/$group/actions/leave")->assertOk();
        $this->actingAs($member)->postJson("/api/groups/$group/actions/leave")->assertForbidden();
        $this->actingAs($admin)->post('/admin/accounts/'.$member->id.'/deactivate')->assertSessionHasErrors('account');
        $this->assertTrue($member->fresh()->is_active);
        $this->assertSame(1, DB::table('group_memberships')->where('group_id', $group)->where('role', 'owner')->where('membership_active', true)->count());
    }

    public function test_removal_revokes_group_only_and_new_invitation_reopens_as_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $group = $this->group($owner);
        $vault = Vault::query()->create(['name' => 'Cofre direto', 'owner_id' => $owner->id]);
        $vault->members()->attach($member->id, ['role' => 'viewer']);
        $this->postJson("/api/groups/$group/actions/associate", ['vault_id' => $vault->id])->assertOk();
        $this->accept($member, $group, $this->invite($owner, $member, $group));
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/change-role", ['target_id' => $member->id, 'role' => 'manager'])->assertOk();
        $this->postJson("/api/groups/$group/actions/remove", ['target_id' => $member->id])->assertOk();
        $this->actingAs($member)->getJson("/api/groups/$group")->assertNotFound();
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertOk();
        $this->actingAs($owner)->postJson("/api/groups/$group/actions/invite", ['email' => $member->email])->assertOk();
        $invitation = DB::table('group_invitations')->where('group_id', $group)->where('state', 'pending')->value('id');
        $this->accept($member, $group, $invitation);
        $this->getJson("/api/groups/$group")->assertOk()->assertJsonPath('data.role', 'member');
        $this->assertDatabaseCount('group_memberships', 2);
    }
}
