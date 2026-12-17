<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccountService;
use App\Services\Identity\ProfileAvatar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupInspectionAndAvatarTest extends TestCase
{
    use RefreshDatabase;

    private string $avatarTestStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->avatarTestStorage = sys_get_temp_dir().'/cianita-avatar-test-'.bin2hex(random_bytes(12));
        mkdir($this->avatarTestStorage.'/app/private', 0700, true);
        // Use the application storage path for avatars only. The session/database test setup is already initialized.
        $this->app->useStoragePath($this->avatarTestStorage);
    }

    protected function tearDown(): void
    {
        if (isset($this->avatarTestStorage)) {
            \Illuminate\Support\Facades\File::deleteDirectory($this->avatarTestStorage);
        }
        parent::tearDown();
    }

    public function test_admin_can_inspect_metadata_but_not_join_or_read_vault(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $admin = User::factory()->create();
        app(AccountService::class)->grantAdmin($admin->email);
        $admin = $admin->fresh();
        $group = $this->actingAs($owner)->postJson('/api/groups', ['name' => 'Grupo privado'])->assertCreated()->json('data.id');
        $vault = Vault::query()->create(['name' => 'Cofre privado', 'owner_id' => $owner->id]);
        $this->postJson("/api/groups/$group/actions/associate", ['vault_id' => $vault->id])->assertOk();
        $this->actingAs($outsider)->getJson('/api/groups')->assertJsonCount(0, 'admin_data');
        $this->getJson("/api/admin/groups/$group")->assertNotFound();
        $this->actingAs($admin)->getJson('/api/groups')->assertJsonCount(0, 'data')->assertJsonCount(1, 'admin_data');
        $this->getJson("/api/admin/groups/$group")->assertOk()->assertJsonPath('data.role', 'observer')->assertJsonCount(1, 'data.members')->assertJsonCount(0, 'data.vaults');
        $this->getJson("/api/groups/$group")->assertNotFound();
        $this->postJson("/api/groups/$group/actions/rename", ['name' => 'Proibido'])->assertNotFound();
        $this->getJson('/api/vaults/'.$vault->id.'/notes')->assertForbidden();
        $this->assertDatabaseMissing('group_memberships', ['group_id' => $group, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('group_events', ['group_id' => $group, 'actor_id' => $admin->id, 'action' => 'admin-inspect']);
        $events = $this->actingAs($owner)->getJson("/api/groups/$group")->assertOk()->json('data.events');
        $this->assertNotContains('admin-inspect', array_column($events, 'action'));
    }

    public function test_avatar_is_scoped_to_self_and_active_group_membership(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $group = $this->actingAs($owner)->postJson('/api/groups', ['name' => 'Grupo'])->assertCreated()->json('data.id');
        $this->postJson("/api/groups/$group/actions/invite", ['email' => $member->email])->assertOk();
        $invite = DB::table('group_invitations')->where('group_id', $group)->where('recipient_id', $member->id)->value('id');
        $this->actingAs($member)->postJson("/api/groups/$group/actions/respond", ['invitation_id' => $invite, 'decision' => 'accept'])->assertOk();
        $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.hash('crc32b', $type.$data, true);
        $png = "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 6, 0, 0, 0)).$chunk('IDAT', gzcompress("\0\xff\0\0\xff")).$chunk('IEND', '');
        $url = "/groups/$group/members/{$member->id}/avatar";
        try {
            $this->postJson('/api/profile/avatar', ['image' => base64_encode('<svg/>')])->assertUnprocessable();
            $this->postJson('/api/profile/avatar', ['image' => base64_encode($png)])->assertOk();
            $this->get('/profile/avatar')->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->actingAs($outsider)->get($url)->assertNotFound();
            $this->actingAs($owner)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->postJson("/api/groups/$group/actions/remove", ['target_id' => $member->id])->assertOk();
            $this->get($url)->assertNotFound();
            $this->actingAs($member)->deleteJson('/api/profile/avatar')->assertOk();
            $this->get('/profile/avatar')->assertNotFound();
        } finally {
            ProfileAvatar::remove($member->id);
        }
    }
}
