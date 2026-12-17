<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrashSpaceRequest;
use App\Http\Requests\EmptyTrashSpaceRequest;
use App\Models\Folder;
use App\Models\Note;
use App\Models\NoteRevision;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\DurableMarkdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SpaceController extends Controller
{
    public function trash(TrashSpaceRequest $request): JsonResponse
    {
        $actor = $request->user();
        $cursor = null;
        if (isset($request->validated()["cursor"])) {
            $decoded = base64_decode($request->validated()["cursor"], true);
            $cursor = $decoded === false ? null : json_decode($decoded, true);
            abort_unless(is_array($cursor) && isset($cursor["date"], $cursor["kind"], $cursor["id"])
                && is_string($cursor["date"]) && preg_match("/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/D", $cursor["date"])
                && in_array($cursor["kind"], ["file", "folder", "vault"], true)
                && is_string($cursor["id"]) && ($cursor["kind"] === "file"
                    ? \Illuminate\Support\Str::isUuid($cursor["id"]) : preg_match("/^[1-9][0-9]{0,17}$/D", $cursor["id"])), 422);
            try {
                $date = \Illuminate\Support\Carbon::parse($cursor["date"]);
                abort_unless($date->toISOString() === $cursor["date"], 422);
            } catch (\Exception) {
                abort(422, "Cursor inválido.");
            }
        }
        $result = DB::transaction(function () use ($actor, $cursor): array {
            AccessResolver::serialize();
            abort_unless($actor->activeNow(), 403);
            $cutoff = now()->subDays(\App\Services\Notes\TrashRetention::DAYS);
            $limit = 100;
            $items = [];
            $compare = static fn (array $a, array $b): int => strcmp($b["deleted_at"], $a["deleted_at"])
                ?: strcmp($a["kind"], $b["kind"])
                ?: ($a["kind"] === "file" ? strcmp((string) $a["id"], (string) $b["id"]) : $a["id"] <=> $b["id"]);
            $append = function (array $rows) use (&$items, $compare, $limit): void {
                $items = array_merge($items, $rows);
                usort($items, $compare);
                $items = array_slice($items, 0, $limit + 1);
            };
            $page = function ($query, string $kind, string $column) use ($cursor, $limit) {
                if ($cursor !== null) {
                    $date = \Illuminate\Support\Carbon::parse($cursor["date"])->setTimezone(config("app.timezone"));
                    $query->where(function ($q) use ($cursor, $kind, $column, $date): void {
                        $q->where($column, "<", $date);
                        $order = strcmp($kind, $cursor["kind"]);
                        if ($order > 0) {
                            $q->orWhere($column, "=", $date);
                        } elseif ($order === 0) {
                            $q->orWhere(fn ($same) => $same->where($column, "=", $date)->where("id", ">", $cursor["id"]));
                        }
                    });
                }
                return $query->orderByDesc($column)->orderBy("id")->limit($limit + 1)->get();
            };
            $deletedVaults = $page(Vault::onlyTrashed()->where("owner_id", $actor->id)->whereNull("purged_at")->where("deleted_at", ">", $cutoff), "vault", "deleted_at");
            $append($deletedVaults->map(fn ($vault) => ["kind" => "vault", "id" => $vault->id, "vault_id" => $vault->id,
                "title" => $vault->name, "original_location" => "Meu espaço", "deleted_at" => $vault->deleted_at->toISOString(),
                "can_restore" => true, "owned" => true])->all());
            foreach (AccessResolver::visibleVaults(Vault::query(), $actor, true)->lazyById(50, "id") as $vault) {
                $snapshot = AccessResolver::snapshot($actor, $vault->id);
                if ($snapshot === null) {
                    continue;
                }
                $owned = $snapshot["owner_id"] === $actor->id;
                $folders = Folder::query()->where("vault_id", $vault->id)->get(["id", "parent_id", "name"])->keyBy("id");
                $location = static function (?int $id) use ($folders, $snapshot): string {
                    $parts = [];
                    $seen = [];
                    while ($id !== null && ! isset($seen[$id]) && AccessResolver::scopeAllows($snapshot, "read", $id) && $folders->has($id)) {
                        $seen[$id] = true;
                        $folder = $folders->get($id);
                        array_unshift($parts, $folder->name);
                        $id = $folder->parent_id;
                    }
                    return implode(" / ", [$snapshot["name"], ...$parts]);
                };
                if ($owned) {
                    $folderRows = $page(Folder::query()->where("vault_id", $vault->id)->whereNotNull("archived_at")->where("archived_at", ">", $cutoff)
                        ->whereNotExists(fn ($q) => $q->selectRaw("1")->from("folders as parent")->whereColumn("parent.id", "folders.parent_id")->whereColumn("parent.vault_id", "folders.vault_id")->whereNotNull("parent.archived_at")), "folder", "archived_at");
                    $append($folderRows->map(fn ($folder) => ["kind" => "folder", "id" => $folder->id, "vault_id" => $vault->id,
                        "vault_name" => $snapshot["name"], "title" => $folder->name, "version" => $folder->version,
                        "deleted_at" => $folder->archived_at->toISOString(), "original_location" => $location($folder->parent_id),
                        "owned" => true, "can_restore" => true])->all());
                }
                $query = Note::onlyTrashed()->whereNull("trash_batch")->where("deleted_at", ">", $cutoff)->where("vault_id", $vault->id)
                    ->whereNotExists(fn ($q) => $q->selectRaw("1")->from("folders as parent")->whereColumn("parent.id", "notes.folder_id")->whereColumn("parent.vault_id", "notes.vault_id")->whereNotNull("parent.archived_at"))->where("version", ">=", 1);
                $notes = $page(AccessResolver::filterNotes($query, $snapshot, "read"), "file", "deleted_at");
                $append($notes->map(fn ($note) => ["kind" => "file", "id" => $note->id, "vault_id" => $vault->id,
                    "vault_name" => $snapshot["name"], "title" => $note->title, "version" => $note->version,
                    "deleted_at" => $note->deleted_at->toISOString(), "original_location" => $location($note->folder_id),
                    "original_size" => $note->original_size, "owned" => $owned,
                    "can_restore" => AccessResolver::scopeAllows($snapshot, "restore", $note->folder_id)])->all());
            }
            $partial = count($items) > $limit;
            $items = array_slice($items, 0, $limit);
            $last = end($items);
            $next = $partial ? base64_encode(json_encode(["date" => $last["deleted_at"], "kind" => $last["kind"], "id" => (string) $last["id"]], JSON_THROW_ON_ERROR)) : null;

            return ["items" => $items, "next_cursor" => $next, "partial" => $partial,
                "can_empty" => (bool) config("trash.auto_purge"),
                "data" => array_values(array_filter($items, fn ($item) => $item["kind"] === "file")),
                "archived_folders" => array_values(array_filter($items, fn ($item) => $item["kind"] === "folder")),
                "deleted_vaults" => array_values(array_map(fn ($item) => $item + ["name" => $item["title"]], array_filter($items, fn ($item) => $item["kind"] === "vault")))];
        });

        return response()->json($result);
    }

    public function emptyTrash(EmptyTrashSpaceRequest $request, \App\Services\Notes\TrashRetention $trash): JsonResponse
    {
        abort_unless(config("trash.auto_purge"), 503, "Limpeza definitiva bloqueada até homologação da recuperação.");

        return response()->json($trash->purge($request->user()));
    }

    public function usage(Request $request): JsonResponse
    {
        $actor = $request->user();
        $data = DB::transaction(function () use ($actor): array {
            AccessResolver::serialize();
            abort_unless($actor->activeNow(), 403);
            $owned = fn () => Vault::withTrashed()->whereNull("purged_at")->where("owner_id", $actor->id);

            $notes = fn () => Note::withTrashed()->whereIn("vault_id", $owned()->select("id"))->where("version", ">=", 1);
            $revisions = fn () => NoteRevision::query()->whereIn("vault_id", $owned()->select("id"))->where("status", "committed");
            $legacy = fn () => $notes()->whereNull("revision_id");
            $ownedVaults = $owned()->orderBy("id")->limit(101)->get(["id", "name"]);
            $vaultBreakdown = [];
            foreach ($ownedVaults->take(100) as $vault) {
                $vaultBreakdown[$vault->id] = ["id" => $vault->id, "name" => $vault->name,
                    "markdown_bytes" => 0, "measured_objects" => 0, "unavailable_objects" => 0, "total_objects" => 0];
            }
            $ids = array_keys($vaultBreakdown);
            foreach ([$revisions(), $legacy()] as $objectsQuery) {
                foreach ($objectsQuery->whereIn("vault_id", $ids)->selectRaw("vault_id, count(*) as object_count")->groupBy("vault_id")->get() as $row) {
                    $vaultBreakdown[$row->vault_id]["total_objects"] += (int) $row->object_count;
                }
            }
            $revisionCount = $revisions()->count();
            $total = $revisionCount + $legacy()->count();
            $limit = 1000;
            $bytes = 0;
            $measured = 0;
            $unavailable = 0;
            $disk = new DurableMarkdown;
            $items = $revisions()->orderBy("id")->limit($limit)->get(["id", "note_id", "vault_id"]);
            $remaining = $limit - $items->count();
            $objects = $items->all();
            if ($remaining > 0) {
                $objects = array_merge($objects, $legacy()->orderBy("id")->limit($remaining)->get(["id", "vault_id"])->all());
            }
            foreach ($objects as $object) {
                try {
                    $size = $disk->size($object->storagePath());
                    $bytes += $size;
                    $measured++;
                    if (isset($vaultBreakdown[$object->vault_id])) {
                        $vaultBreakdown[$object->vault_id]["markdown_bytes"] += $size;
                        $vaultBreakdown[$object->vault_id]["measured_objects"]++;
                    }
                } catch (RuntimeException) {
                    $unavailable++;
                    if (isset($vaultBreakdown[$object->vault_id])) {
                        $vaultBreakdown[$object->vault_id]["unavailable_objects"]++;
                    }
                }
            }

            foreach ($vaultBreakdown as &$row) {
                $row["measurement_complete"] = $row["measured_objects"] === $row["total_objects"] && $row["unavailable_objects"] === 0;
            }
            unset($row);

            return [
                "by_vault" => array_values($vaultBreakdown),
                "breakdown_partial" => $ownedVaults->count() > 100,
                "vaults" => $owned()->count(),
                "notes" => $notes()->count(),
                "revisions" => $revisionCount,
                "markdown_bytes" => $bytes,
                "original_bytes" => (int) $notes()->sum("original_size"),
                "measurement_complete" => $measured === $total && $unavailable === 0,
                "measured_objects" => $measured,
                "total_objects" => $total,
                "unavailable_objects" => $unavailable,
            ];
        });

        return response()->json(["data" => $data]);
    }
}
