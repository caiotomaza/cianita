<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AccessResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_roles_are_consistent_across_policy_listing_and_resolver(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $reader = User::factory()->create();
        $unknown = User::factory()->create();
        $instance = User::factory()->create();
        $instance->is_instance_admin = true;
        $instance->save();
        $vault = Vault::query()->create(['name' => 'Sintético', 'owner_id' => $owner->id]);
        $vault->members()->attach($editor->id, ['role' => 'editor']);
        $vault->members()->attach($reader->id, ['role' => 'viewer']);
        $vault->members()->attach($unknown->id, ['role' => 'admin']);
        foreach ([[$owner, true, true, true], [$editor, true, true, false], [$reader, true, false, false],
            [$unknown, false, false, false], [$instance, false, false, false]] as [$actor, $read, $write, $transfer]) {
            $this->assertSame($read, AccessResolver::allows($actor, $vault->id, 'read'));
            $this->assertSame($write, Gate::forUser($actor)->allows('update', $vault));
            $this->assertSame($transfer, Gate::forUser($actor)->allows('transfer', $vault));
            $this->assertSame($read, Vault::query()->visibleTo($actor)->whereKey($vault->id)->exists());
            $this->actingAs($actor)->getJson('/api/vaults/'.$vault->id.'/notes')->assertStatus($read ? 200 : 403);
        }
        $this->assertFalse(AccessResolver::allows($editor, $vault->id, 'share'));
        $this->assertFalse(AccessResolver::allows($owner, $vault->id, 'unknown'));
    }

    public function test_stale_owner_and_credential_generation_do_not_authorize(): void
    {
        $old = User::factory()->create();
        $next = User::factory()->create();
        $vault = Vault::query()->create(['name' => 'Sintético', 'owner_id' => $old->id]);
        DB::table('vaults')->where('id', $vault->id)->update(['owner_id' => $next->id]);
        $this->assertFalse(Gate::forUser($old)->allows('view', $vault));
        $this->assertFalse(Gate::forUser($old)->allows('transfer', $vault));
        $this->assertTrue(Gate::forUser($next)->allows('transfer', $vault));
        DB::table('users')->where('id', $next->id)->increment('credential_epoch');
        $this->assertFalse(AccessResolver::allows($next, $vault->id, 'read'));
        $this->assertFalse(Vault::query()->visibleTo($next)->whereKey($vault->id)->exists());
        $this->assertTrue(AccessResolver::allows($next->fresh(), $vault->id, 'read'));
    }
}
