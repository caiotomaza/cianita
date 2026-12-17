<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSharingRequest;
use App\Http\Requests\StoreSharingRequest;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Identity\GrantService;
use App\Services\Notes\FolderService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

final class SharingController extends Controller
{
    public function index(IndexSharingRequest $request, Vault $vault, FolderService $folders): View
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, "share", function (Vault $locked) use ($actor, $folders, $request): View {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $owner = $locked->owner_id === $actor->id;
            $tree = $folders->overview($actor, $locked->id);
            $scopes = array_values(array_filter($tree["folders"], fn ($f) => ! $f["archived"] && AccessResolver::scopeAllows($snapshot, "share", $f["id"])));
            $filter = $request->validated();
            $selectedFolder = isset($filter["folder_id"]) ? (int) $filter["folder_id"] : null;
            abort_if($selectedFolder !== null && ! in_array($selectedFolder, array_column($scopes, "id"), true), 404);
            $grants = DB::table("acl_grants")->where("vault_id", $locked->id)
                ->when(! $owner, fn ($q) => $q->where("issuer_id", $actor->id)->whereNotNull("delegated_from_id"))
                ->orderByDesc("id")->limit(201)->get()->filter(fn ($grant) => $owner || (GrantService::validDelegation($grant) && AccessResolver::scopeAllows($snapshot, "share", $grant->folder_id === null ? null : (int) $grant->folder_id)))->values();
            $groups = DB::table("knowledge_groups as g")->join("group_memberships as m", "m.group_id", "=", "g.id")
                ->where("m.user_id", $actor->id)->where("m.membership_active", true)->whereNull("g.archived_at")->orderBy("g.name")->get(["g.id", "g.name"]);
            return view("vaults.sharing", [
                "vaultId" => $locked->id, "vaultName" => $snapshot["name"], "owner" => $owner,
                "rootAllowed" => AccessResolver::scopeAllows($snapshot, "share", null), "folders" => $scopes, "selectedFolder" => $selectedFolder,
                "groups" => $groups, "grants" => $grants->take(200), "truncated" => $grants->count() > 200,
                "legacy" => $owner ? $locked->members()->get(["users.id", "users.name", "users.email"]) : collect(),
            ]);
        }, true);
    }

    public function store(StoreSharingRequest $request, Vault $vault, GrantService $service): RedirectResponse
    {
        $actor = $request->user();
        AccessResolver::withVault($actor, $vault->id, "share", function (Vault $locked) use ($request, $actor, $service): void {
            $data = $request->validated();
            $folder = isset($data["folder_id"]) ? (int) $data["folder_id"] : null;
            abort_unless(AccessResolver::allows($actor, $locked->id, "share", $folder), 403);
            $user = null;
            $group = isset($data["group_id"]) ? (int) $data["group_id"] : null;
            if (isset($data["email"])) {
                $user = User::query()->whereRaw("lower(trim(email)) = ?", [mb_strtolower(trim($data["email"]))])->where("is_active", true)->value("id");
                abort_if($user === null, 422, "Destinatário indisponível.");
            } else {
                abort_unless(DB::table("group_memberships")->where("group_id", $group)->where("user_id", $actor->id)->where("membership_active", true)->exists(), 422, "Grupo indisponível.");
            }
            $grantId = $service->issue($actor, $locked->id, $folder, $user === null ? null : (int) $user, $group, $data["role"], $data["abilities"] ?? []);
            DB::afterCommit(fn () => Log::notice("acl_event", ["action" => "issue", "vault_id" => $locked->id, "grant_id" => $grantId, "actor_id" => $actor->id]));
        }, true);
        return redirect()->route("sharing.index", $vault)->with("status", "Concessão registrada.");
    }

    public function revoke(Request $request, Vault $vault, int $grant, GrantService $service): RedirectResponse
    {
        $actor = $request->user();
        $service->revoke($actor, $vault->id, $grant);
        Log::notice("acl_event", ["action" => "revoke", "vault_id" => $vault->id, "grant_id" => $grant, "actor_id" => $actor->id]);
        return redirect()->route("sharing.index", $vault)->with("status", "Concessão revogada. Outros vínculos independentes podem manter acesso.");
    }

    public function revokeLegacy(Request $request, Vault $vault, int $member): RedirectResponse
    {
        $actor = $request->user();
        AccessResolver::withVault($actor, $vault->id, "share", function (Vault $locked) use ($actor, $member): void {
            abort_unless($locked->owner_id === $actor->id && $member !== $actor->id, 403);
            abort_unless($locked->members()->detach($member) === 1, 404);
            if (DB::getDriverName() !== "pgsql") {
                $locked->increment("authorization_epoch");
            }
        });
        Log::notice("acl_event", ["action" => "revoke_legacy", "vault_id" => $vault->id, "target_id" => $member, "actor_id" => $actor->id]);
        return redirect()->route("sharing.index", $vault)->with("status", "Vínculo direto removido.");
    }
}
