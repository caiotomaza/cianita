<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\LoginSession;
use App\Support\ProductIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        // Sem nenhum usuário cadastrado: obrigar a inicialização e bloquear login.
        if (User::query()->doesntExist()) {
            return redirect()->route('inicializacao');
        }

        return view('auth.login', ProductIdentity::presentation() + ['setup' => false]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $login = mb_strtolower(trim((string) $request->input('login')));
        $password = $request->input('password');
        $remember = $request->boolean('remember');
        if ($remember && config('session.driver') === 'cookie') {
            throw ValidationException::withMessages(['remember' => 'Relembrar exige armazenamento de sessão no servidor.']);
        }

        $account = DB::transaction(function () use ($login, $password): ?User {
            $column = str_contains($login, '@') ? 'email' : 'username';
            $user = User::query()->whereRaw("lower(trim($column)) = ?", [$login])
                ->where('is_active', true)->lockForUpdate()->first();
            if (! $user || ! Hash::check($password, $user->password)) {
                return null;
            }
            $user->last_login_at = now();
            $user->save();

            return $user;
        });

        if (! $account) {
            throw ValidationException::withMessages(['login' => 'Credenciais inválidas.']);
        }
        Auth::login($account, false);
        $request->session()->regenerate();
        $request->session()->put('cianita.credential_epoch', $request->user()->credential_epoch);
        $request->session()->put(LoginSession::KEY, LoginSession::issue($remember, now()->timestamp));

        return redirect('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
