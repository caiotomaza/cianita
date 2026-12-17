<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManageAccountRequest;
use App\Models\User;
use App\Services\Identity\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountAdminController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function index(): View
    {
        Gate::authorize('administer', User::class);

        return view('admin.accounts', ['accounts' => User::query()->whereNull('removed_at')->orderBy('name')->paginate(30)]);
    }

    public function store(ManageAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->accounts->create($data['name'], $data['email'], $data['password'], actor: $request->user());

        return redirect()->route('admin.accounts')->with('status', 'Conta criada.');
    }

    public function update(ManageAccountRequest $request, int $account): RedirectResponse
    {
        $data = $request->validated();
        $this->accounts->edit($request->user(), $account, $data['name'], $data['email']);

        return redirect()->route('admin.accounts')->with('status', 'Conta atualizada.');
    }

    public function deactivate(Request $request, int $account): RedirectResponse
    {
        Gate::authorize('administer', User::class);
        try {
            $this->accounts->status($request->user(), $account, false);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return redirect()->route('admin.accounts')->withErrors(['account' => $exception->getMessage()]);
        }

        return redirect()->route('admin.accounts')->with('status', 'Conta desativada.');
    }

    public function reactivate(Request $request, int $account): RedirectResponse
    {
        Gate::authorize('administer', User::class);
        $this->accounts->status($request->user(), $account, true);

        return redirect()->route('admin.accounts')->with('status', 'Conta reativada.');
    }
}
