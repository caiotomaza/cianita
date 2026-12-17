<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Identity\AccountService;
use App\Support\LoginSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class LoginExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function sessionCookie($response): Cookie
    {
        $cookie = collect($response->headers->getCookies())
            ->first(fn (Cookie $cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertInstanceOf(Cookie::class, $cookie);

        return $cookie;
    }

    public function test_login_shows_default_choice_metadata_and_public_links(): void
    {
        // R39: primeiro usuário se torna admin, depois /login carrega normalmente
        User::factory()->create(['is_instance_admin' => true]);
        $this->withoutVite();
        config(['cianita.version' => 'cianita-local-2026-12-16-r36', 'cianita.local_lab' => true]);
        $this->get('/login')->assertOk()
            ->assertSee('Relembrar')
            ->assertSee('checked', false)
            ->assertSee('R36 · Desenvolvimento')
            ->assertSee('href="https://caiotomaza.github.io/projetos/cianita/"', false)
            ->assertSee('https://github.com/caiotomaza/cianita')
            ->assertDontSee('Contas são criadas pelo administrador da instância.')
            ->assertDontSee('Instância local');

    }

    public function test_checked_login_persists_session_only_until_absolute_expiry(): void
    {
        $user = User::factory()->create(['password' => 'senha-sintetica']);
        $originalToken = $user->remember_token;
        $start = now()->startOfSecond();
        $this->travelTo($start);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'senha-sintetica', 'remember' => '1']);
        $response->assertRedirect('/')->assertSessionHas(LoginSession::KEY.'.remember', true);
        $cookie = $this->sessionCookie($response);
        $this->assertSame($start->timestamp + LoginSession::MAX_MINUTES * 60, $cookie->getExpiresTime());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertNull($cookie->getDomain());
        $this->assertSame($originalToken, $user->fresh()->remember_token);
        $this->assertFalse(Auth::guard()->viaRemember());

        $this->travelTo($start->copy()->addDay());
        $later = $this->getJson('/api/vaults')->assertOk();
        $this->assertSame($cookie->getExpiresTime(), $this->sessionCookie($later)->getExpiresTime());
        $this->travelTo($start->copy()->addDays(30));
        $this->getJson('/api/vaults')->assertUnauthorized()->assertSessionMissing(LoginSession::KEY);
        $this->travelBack();
    }

    public function test_unchecked_login_is_browser_session_only_and_idle_timeout_remains(): void
    {
        $user = User::factory()->create(['password' => 'senha-sintetica']);
        $start = now()->startOfSecond();
        $this->travelTo($start);
        config(['session.idle_lifetime' => 120]);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'senha-sintetica', 'remember' => '0']);
        $response->assertRedirect('/')->assertSessionHas(LoginSession::KEY.'.remember', false);
        $this->assertSame(0, $this->sessionCookie($response)->getExpiresTime());
        $this->travelTo($start->copy()->addMinutes(120));
        $this->getJson('/api/vaults')->assertUnauthorized();
        $this->travelBack();
    }

    public function test_unchecked_choice_survives_validation_and_missing_field_is_safe(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['password' => 'senha-sintetica']);
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'errada', 'remember' => '0'])
            ->assertRedirect('/login')->assertSessionHasInput('remember', '0');
        $this->get('/login')->assertOk()->assertDontSee('checked', false);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'senha-sintetica', 'remember' => '2'])
            ->assertUnprocessable()->assertJsonValidationErrors('remember');
        $this->post('/login', ['email' => $user->email, 'password' => 'senha-sintetica'])
            ->assertRedirect('/')->assertSessionHas(LoginSession::KEY.'.remember', false);
    }

    public function test_logout_and_password_recovery_revoke_a_remembered_session(): void
    {
        $user = User::factory()->create(['password' => 'senha-sintetica']);
        $credentials = ['email' => $user->email, 'password' => 'senha-sintetica', 'remember' => '1'];
        $this->post('/login', $credentials)->assertRedirect('/');
        $logout = $this->post('/logout')->assertRedirect('/login')->assertSessionMissing(LoginSession::KEY);
        $this->assertSame(0, $this->sessionCookie($logout)->getExpiresTime());
        $this->getJson('/api/vaults')->assertUnauthorized();
        $this->post('/login', $credentials)->assertRedirect('/');
        app(AccountService::class)->recover($user->email, 'nova-senha-sintetica');
        $this->getJson('/api/vaults')->assertUnauthorized()->assertSessionMissing(LoginSession::KEY);
    }

    public function test_remember_cannot_use_the_cookie_only_session_driver(): void
    {
        $user = User::factory()->create(['password' => 'senha-sintetica']);
        config(['session.driver' => 'cookie']);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'senha-sintetica', 'remember' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('remember');
        $this->assertGuest();
    }

    public function test_legacy_session_lacking_expiry_metadata_cannot_be_extended(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession([
            Auth::guard()->getName() => $user->id,
            'cianita.credential_epoch' => $user->credential_epoch,
        ])->getJson('/api/vaults')->assertUnauthorized();
    }
}
