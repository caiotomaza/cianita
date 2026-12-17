<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Identity\AccountService;
use App\Services\Identity\GroupService;
use App\Services\Identity\InstanceMail;
use App\Services\Identity\ProfileAvatar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class SettingsController extends Controller
{
    public function __construct(private readonly AccountService $accounts, private readonly InstanceMail $mail) {}

    public function directory(Request $request): JsonResponse
    {
        Log::notice('admin-directory', ['actor_id' => $request->user()->id]);
        $users = User::query()->whereNull('removed_at')->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'is_instance_admin', 'is_active', 'last_login_at',
                'storage_limit_bytes', 'storage_used_bytes']);
        $users->each(fn (User $user) => $user->has_avatar = ProfileAvatar::exists($user->id));

        return response()->json(['users' => $users,
            'groups' => DB::table('knowledge_groups')->orderBy('name')->get(['id', 'name', 'archived_at']),
            'members' => DB::table('group_memberships')->where('membership_active', true)
                ->get(['group_id', 'user_id', 'role', 'co_admin'])]);
    }

    public function save(Request $request, ?int $account = null): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'username' => 'required|string|alpha_dash|max:255',
            'email' => 'required|email|max:255', 'password' => 'prohibited', 'is_instance_admin' => 'prohibited',
            'is_active' => 'prohibited', 'role' => 'prohibited', 'credential_epoch' => 'prohibited',
            'storage_limit_bytes' => 'nullable|integer|min:0']);
        $storageLimit = $data['storage_limit_bytes'] ?? null;
        if ($storageLimit !== null && $storageLimit < 0) {
            throw ValidationException::withMessages(['storage_limit_bytes' => 'A cota não pode ser negativa. Zero significa ilimitado.']);
        }
        if ($account === null) {
            $temporary = bin2hex(random_bytes(16));
            $this->accounts->create($data['name'], $data['email'], $temporary, $data['username'], $request->user(), $storageLimit);

            return response()->json(['temporary' => $temporary], 201);
        }
        $this->accounts->edit($request->user(), $account, $data['name'], $data['email'], $data['username'], $storageLimit);

        return response()->json(['ok' => true]);
    }

    public function action(Request $request, int $account, string $action): JsonResponse
    {
        $request->validate(['confirm' => 'accepted', 'password' => 'prohibited']);
        if (in_array($action, ['reset', 'codes'], true)) {
            $target = $this->accounts->requestAction($request->user(), $account, $action);

            return response()->json(['mail' => $action === 'reset' ? $this->mail->notify($target->email) : null]);
        }
        $this->accounts->status($request->user(), $account, $action === 'reactivate', $action === 'delete');

        return response()->json(['ok' => true]);
    }

    public function move(Request $request, int $account, GroupService $groups): JsonResponse
    {
        $data = $request->validate(['from' => 'required|integer|min:1', 'to' => 'required|integer|min:1|different:from']);
        $groups->moveMember($request->user(), (int) $data['from'], (int) $data['to'], $account);

        return response()->json(['ok' => true]);
    }

    public function group(Request $request, int $group, GroupService $groups): JsonResponse
    {
        $data = $request->validate(['name' => 'required_without:user_id|string|max:120',
            'user_id' => 'required_without:name|integer|min:1|prohibits:name',
            'role' => 'required_with:user_id|in:admin,member,remove,transfer']);
        $groups->administer($request->user(), $group, $data);

        return response()->json(['ok' => true]);
    }

    public function mail(Request $request): JsonResponse
    {
        if ($request->isMethod('get')) {
            return response()->json($this->mail->settings());
        }
        $data = $request->validate(['sender' => 'nullable|email|max:255',
            'current_password' => 'required|string', 'enabled' => 'required|boolean',
            'app_password' => ['nullable', 'string', 'max:32', 'regex:/^(?:[A-Za-z0-9] *){16}$/D']]);

        return response()->json($this->mail->save($request->user(), $data));
    }

    public function test(Request $request): JsonResponse
    {
        return response()->json(['mail' => $this->mail->notify($request->user()->email, true)]);
    }
}
