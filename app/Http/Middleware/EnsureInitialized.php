<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureInitialized
{
    public function handle(Request $request, Closure $next): Response
    {
        // Rotas sempre acessíveis, mesmo sem nenhum usuário cadastrado:
        // inicialização, login, healthcheck e assets estáticos.
        $excluded = $request->is('inicializacao', 'inicializacao/*', 'login', 'up')
            || str_starts_with($request->path(), 'vendor/')
            || str_starts_with($request->path(), '_ignition/')
            || str_ends_with($request->path(), '.css')
            || str_ends_with($request->path(), '.js')
            || str_ends_with($request->path(), '.svg')
            || str_ends_with($request->path(), '.png')
            || str_ends_with($request->path(), '.ico')
            || str_ends_with($request->path(), '.woff2')
            || str_ends_with($request->path(), '.woff')
            || str_ends_with($request->path(), '.ttf')
            || str_ends_with($request->path(), '.otf')
            || str_ends_with($request->path(), '.eot');

        if ($excluded) {
            return $next($request);
        }

        // Antes de qualquer usuário existir, tudo o mais é bloqueado.
        if (! User::query()->exists()) {
            return redirect()->route('inicializacao');
        }

        return $next($request);
    }
}
