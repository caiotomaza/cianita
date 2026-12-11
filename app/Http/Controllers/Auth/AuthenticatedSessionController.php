<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Identity\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $authenticated = DB::transaction(function () use ($credentials): bool {
            $normalized = AccountService::email($credentials['email']);
            $account = User::query()->whereRaw('lower(trim(email)) = ?', [$normalized])->lockForUpdate()->first();
            $credentials['email'] = $account?->email ?? $normalized;
            $credentials['is_active'] = true;

            return Auth::attempt($credentials);
        });
        if (! $authenticated) {
            throw ValidationException::withMessages(['email' => 'Credenciais inválidas.']);
        }

        $request->session()->regenerate();
        $request->session()->put('cianita.credential_epoch', $request->user()->credential_epoch);

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
