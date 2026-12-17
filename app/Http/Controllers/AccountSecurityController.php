<?php

namespace App\Http\Controllers;

use App\Services\Identity\AccountService;
use App\Support\LoginSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

final class AccountSecurityController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['required' => $user->password_required, 'pending' => $user->codes_requested,
            'fresh' => $this->fresh($request), 'remaining' => count($user->recovery_digests ?? [])]);
    }

    private function fresh(Request $request): bool
    {
        $issued = $request->session()->get(LoginSession::KEY.'.issued_at', 0);

        return $issued >= now()->timestamp - 120;
    }

    public function codes(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => 'sometimes|required|string', 'user_id' => 'prohibited']);

        return response()->json(['codes' => $this->accounts->codes($request->user(), $data['current_password'] ?? null, $this->fresh($request))]);
    }

    private function passwordRules(): array
    {
        return ['required', 'confirmed', 'string', 'min:12', 'max:72', function ($attribute, $value, $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('Use uma senha válida de até 72 bytes.');
            }
        }];
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => 'required|string', 'password' => $this->passwordRules(),
            'user_id' => 'prohibited', 'email' => 'prohibited']);
        $account = $this->accounts->changePassword($request->user(), $data);
        Auth::setUser($account);
        $request->session()->regenerate(true);
        $request->session()->put('cianita.credential_epoch', $account->credential_epoch);
        $request->session()->put(LoginSession::KEY, LoginSession::issue(false, now()->timestamp));

        return response()->json(['csrf' => csrf_token()]);
    }

    public function recover(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'code' => 'required|string|size:6',
            'password' => $this->passwordRules()]);
        $key = 'codes:'.hash('sha256', AccountService::email($data['email']));
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        RateLimiter::hit($key, 900);
        $this->accounts->changePassword(null, $data);
        RateLimiter::clear($key);

        return redirect('/login')->with('status', 'Senha alterada. Entre com a nova senha.');
    }
}
