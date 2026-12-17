<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Identity\AccessResolver;
use App\Services\Identity\AccountService;
use App\Support\ProductIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class FirstSetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        // Só permite setup se não houver nenhum usuário cadastrado.
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        return view('auth.first-setup', ProductIdentity::presentation());
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::query()->exists()) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            AccessResolver::serialize();
            abort_if(User::query()->exists(), 409);
            $account = app(AccountService::class)->create(
                $validated['name'],
                $validated['email'],
                $validated['password'],
                $validated['username']
            );
            // O primeiro usuário é o administrador da instância.
            app(AccountService::class)->grantAdmin($account->email);

            return $account->refresh();
        });

        // Não faz login automático: redireciona ao login para o titular inserir credenciais.
        $request->session()->flush();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('setup-ok', 'Conta criada. Entre com seu e-mail e senha.');
    }
}
