<?php

namespace App\Http\Middleware;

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
        // Sessão real sempre contém a chave do SessionGuard. Remember-me não é oferecido.
        $stored = $request->session()->has($guard->getName());
        if (! $user || ! $user->activeNow() || $guard->viaRemember()
            || ($stored && $request->session()->get('cianita.credential_epoch') !== $user->credential_epoch)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Sessão indisponível.'], 401)->header('Cache-Control', 'no-store');
            }

            return redirect()->route('login')->header('Cache-Control', 'no-store');
        }

        return $next($request);
    }
}
