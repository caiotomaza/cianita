<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationRoutesTest extends TestCase
{
    use RefreshDatabase;
    public function test_home_page_requires_authentication(): void
    {
        // R39: primeiro usuário se torna admin, depois home exige login
        User::factory()->create(['is_instance_admin' => true]);
        $this->get('/')->assertRedirect('/login');
    }

    public function test_health_route_is_available_without_authentication(): void
    {
        $this->get('/up')->assertOk();
    }
}
