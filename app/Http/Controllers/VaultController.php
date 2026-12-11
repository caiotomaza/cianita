<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vault;
use App\Support\VaultMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VaultController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Vault::class);

        $actor = $request->user();
        $actorId = $actor->getKey();
        $vaults = Vault::query()->visibleTo($actor)
            ->orderBy('name')->get(['id', 'name', 'owner_id', 'created_at'])
            ->map(function (Vault $vault) use ($actorId): ?array {
                $role = $vault->owner_id === $actorId
                    ? null
                    : $vault->members()->whereKey($actorId)->first()?->pivot->role;
                $access = VaultMembership::visibleAccess($vault->owner_id, $actorId, $role);
                if ($access === null) {
                    return null;
                }

                return array_merge([
                    'id' => $vault->id,
                    'name' => $vault->name,
                    'owner_id' => $vault->owner_id,
                ], $access);
            })->filter()->values();

        return response()->json(['data' => $vaults]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Vault::class);
        $validated = $request->validate(['name' => ['required', 'string', 'min:1', 'max:120']]);

        $vault = DB::transaction(function () use ($request, $validated): Vault {
            $actor = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($actor->is_active && $actor->credential_epoch === $request->user()->credential_epoch, 403);

            return $actor->personalSpace()->firstOrFail()->vaults()->create([
                'name' => $validated['name'],
            ]);
        });

        $access = VaultMembership::visibleAccess($vault->owner_id, $request->user()->getKey(), null);

        return response()->json(['data' => array_merge($vault->toArray(), $access ?? [])], 201);
    }
}
