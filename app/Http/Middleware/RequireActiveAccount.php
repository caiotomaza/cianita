<?php

namespace App\Http\Middleware;

use App\Support\LoginSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $guard = Auth::guard();
        // Não emitir/aceitar recaller do guard: lembrar é manter a sessão
        // revogável no servidor, com prazo absoluto. Sessões antigas sem
        // política explícita precisam autenticar novamente.
        $session = $request->session();
        $stored = $session->has($guard->getName());
        $login = $session->get(LoginSession::KEY);
        $now = now()->timestamp;
        if (! $user || ! $user->activeNow() || $guard->viaRemember()
            || ($stored && ($session->get('cianita.credential_epoch') !== $user->credential_epoch
                || ! LoginSession::valid($login, $now, (int) config('session.idle_lifetime'))))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Sessão indisponível.'], 401)->header('Cache-Control', 'no-store');
            }

            return redirect()->route('login')->header('Cache-Control', 'no-store');
        }

        if ($user->password_required && ! $request->is('/', 'api/account/state', 'api/account/password')) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'Troque a senha para continuar.'], 423)
                : redirect('/');
        }

        if ($stored && ! $request->is('api/account/state')) {
            $login['last_seen_at'] = $now;
            $session->put(LoginSession::KEY, $login);
        }

        return $next($request);
    }
}
