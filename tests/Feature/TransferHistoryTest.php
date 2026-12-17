<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TransferHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_gets_a_response_specific_style_nonce(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withoutVite();
        $first = $this->get('/')->assertOk();
        $policy = $first->headers->get('Content-Security-Policy');
        $this->assertSame(1, preg_match("~style-src 'self' 'nonce-([^']+)'~", $policy, $matches));
        $first->assertSee('name="editor-style-nonce" content="'.$matches[1].'"', false);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringNotContainsString($matches[1], $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_history_is_scoped_encrypted_and_updated_by_operation(): void
    {
        [$alice, $bob] = User::factory()->count(2)->create();
        $row = ['operation' => (string) Str::uuid(), 'name' => 'Ação.zip', 'direction' => 'Upload',
            'status' => 'running', 'processed' => 0, 'confirmed' => 0];
        $this->actingAs($alice)->postJson('/api/transfers', $row)->assertOk();
        $row['status'] = 'done';
        $this->postJson('/api/transfers', $row)->assertOk();
        $this->getJson('/api/transfers')->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'done');
        $this->assertStringNotContainsString('.zip', DB::table('transfer_history')->value('payload'));
        $this->actingAs($bob)->getJson('/api/transfers')->assertExactJson(['data' => []]);
        $this->postJson('/api/transfers', array_merge($row, ['name' => '../file']))->assertUnprocessable();
    }

    public function test_progress_and_cancellation_are_private_and_cancelled_upload_cannot_publish(): void
    {
        [$alice, $bob] = User::factory()->count(2)->create();
        $id = (string) Str::uuid();
        $url = '/api/transfers/progress?operation='.$id;
        $this->actingAs($alice)->postJson('/api/transfers/cancel', ['operation' => $id])->assertOk();
        $job = ['kind' => 'folder-plan', 'name' => 'Caderno', 'operation' => $id,
            'entries' => [['path' => 'Texto.md', 'kind' => 'file']]];
        $this->postJson('/api/vaults/import', $job)->assertStatus(409);
        $this->assertDatabaseMissing('vaults', ['name' => 'Caderno']);
        $this->actingAs($bob)->postJson('/api/vaults/import', $job)->assertCreated();
        $this->getJson($url)->assertExactJson(['data' => null]);
    }

    public function test_quota_blocks_import_before_creating_a_vault(): void
    {
        $actor = User::factory()->create(['storage_limit_bytes' => 3]);
        $this->actingAs($actor)->postJson('/api/vaults/import', [
            'kind' => 'folder', 'name' => 'Caderno',
            'entries' => [['path' => 'Nota.md', 'kind' => 'file', 'encoded' => base64_encode('texto')]],
        ])->assertStatus(409);
        $this->assertDatabaseMissing('vaults', ['name' => 'Caderno']);
    }
}
