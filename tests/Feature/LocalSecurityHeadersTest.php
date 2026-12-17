<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalSecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirect_and_authenticated_page_have_security_headers(): void
    {
        // R39: primeiro usuário se torna admin, depois /login carrega normalmente
        User::factory()->create(['is_instance_admin' => true]);
        $this->withoutVite();
        $login = $this->get('/login');
        $login->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $login->headers->get('Cache-Control'));
        $this->assertStringContainsString("form-action 'self'", $login->headers->get('Content-Security-Policy'));
        $this->get('/')->assertRedirect('/login')->assertHeader('X-Content-Type-Options', 'nosniff');
        $user = User::factory()->create();
        $page = $this->actingAs($user)->get('/');
        $page->assertOk()->assertHeader('X-Cianita-Account', (string) $user->id);
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->getJson('/api/vaults')->assertOk()->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_remote_host_and_cross_origin_are_not_enabled(): void
    {
        // R39: primeiro usuário se torna admin, depois rotas são acessíveis
        User::factory()->create(['is_instance_admin' => true]);
        $this->withoutVite();
        $this->get('http://remote.example.invalid/login', ['X-Forwarded-Proto' => 'https'])
            ->assertForbidden()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('https://remote.example.invalid/login')->assertForbidden();
        $response = $this->withHeaders(['Origin' => 'https://remote.example.invalid', 'Access-Control-Request-Method' => 'POST'])->options('/api/vaults');
        $response->assertHeaderMissing('Access-Control-Allow-Origin')->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_https_cookie_is_secure_and_session_cookie_is_httponly(): void
    {
        // R39: primeiro usuário se torna admin, depois /login carrega normalmente
        User::factory()->create(['is_instance_admin' => true]);
        $this->withoutVite();
        $response = $this->get('https://localhost/login');
        $response->assertOk();
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertNull($cookie->getDomain());
    }

    public function test_validation_error_does_not_allow_cache(): void
    {
        // R39: primeiro usuário se torna admin, depois /login aceita POST
        User::factory()->create(['is_instance_admin' => true]);
        $response = $this->postJson('/login', ['email' => 'invalid']);
        $response->assertUnprocessable()->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
