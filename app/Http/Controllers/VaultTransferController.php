<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferVaultRequest;
use App\Models\Vault;
use App\Services\Identity\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VaultTransferController extends Controller
{
    public function create(Vault $vault): View
    {
        Gate::authorize('transfer', $vault);

        return view('vaults.transfer', ['vault' => $vault]);
    }

    public function store(TransferVaultRequest $request, Vault $vault, AccountService $accounts): RedirectResponse
    {
        $data = $request->validated();
        $accounts->transfer($request->user(), $vault->id, $data['recipient_email'], $data['password']);

        return redirect()->route('app');
    }
}
