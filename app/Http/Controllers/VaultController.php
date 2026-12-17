<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVaultRequest;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Support\VaultMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VaultController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize("viewAny", Vault::class);

        $actor = $request->user();
        $vaults = DB::transaction(function () use ($actor) {
            AccessResolver::serialize();

            return AccessResolver::visibleVaults(Vault::query(), $actor, true)
                ->orderBy("id")->lockForUpdate()->get(["id", "name", "owner_id", "created_at"])
                ->map(function (Vault $vault) use ($actor): ?array {
                    $current = AccessResolver::snapshot($actor, $vault->id);
                    if ($current === null) {
                        return null;
                    }

                    return array_merge([
                        "id" => $vault->id,
                        "name" => $current["name"],
                        "owner_id" => $current["owner_id"],
                        "created_at" => $current["partial"] ? null : $vault->created_at?->toISOString(),
                        "can_share" => AccessResolver::any($current, "share"),
                        "can_export" => AccessResolver::scopeAllows($current, "export", null),
                    ], $current["descriptor"]);
                })->filter()->sortBy("name")->values();
        });

        return response()->json(["data" => $vaults]);
    }

    public function store(StoreVaultRequest $request): JsonResponse
    {
        Gate::authorize("create", Vault::class);
        $validated = $request->validated();

        $vault = DB::transaction(function () use ($request, $validated): Vault {
            $actor = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($actor->is_active && $actor->credential_epoch === $request->user()->credential_epoch, 403);

            return $actor->personalSpace()->firstOrFail()->vaults()->create([
                "name" => $validated["name"],
            ]);
        });

        $access = VaultMembership::visibleAccess($vault->owner_id, $request->user()->getKey(), null);

        return response()->json(["data" => array_merge($vault->toArray(), $access ?? [])], 201);
    }

    public function destroy(Request $request, int $vault, \App\Services\Notes\TrashRetention $trash): JsonResponse
    {
        $trash->vault($request->user(), $vault, false);
        return response()->json(["message" => "Cofre enviado à lixeira."]);
    }

    public function restore(Request $request, int $vault, \App\Services\Notes\TrashRetention $trash): JsonResponse
    {
        $trash->vault($request->user(), $vault, true);
        return response()->json(["message" => "Cofre restaurado."]);
    }
}
