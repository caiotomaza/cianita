<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexNoteHistoryRequest;
use App\Models\NoteRevision;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\NoteWriteService;
use App\Support\NoteReference;
use Illuminate\Http\JsonResponse;

final class NoteHistoryController extends Controller
{
    public function __invoke(IndexNoteHistoryRequest $request, Vault $vault, string $note, NoteWriteService $storage, ?string $revision = null): JsonResponse
    {
        $actor = $request->user();

        return AccessResolver::withVault($actor, $vault->id, "read", function (Vault $locked) use ($actor, $request, $note, $revision, $storage): JsonResponse {
            abort_unless($locked->owner_id === $actor->id, 403);
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $record = AccessResolver::filterNotes($locked->notes()->getQuery()->where("version", ">=", 1), $snapshot, "read")->whereKey($id)->firstOrFail();
            abort_if($record->password_locked, 423, "Nota protegida.");
            abort_if($record->original_sha256 !== null, 422, "Original imutável.");
            $query = NoteRevision::query()->where("vault_id", $locked->id)->where("note_id", $record->id)
                ->where("status", "committed")->where("version", "<=", $record->version);
            if ($revision !== null) {
                $revisionId = NoteReference::canonicalUuid($revision);
                abort_if($revisionId === null, 404);
                $item = $query->whereKey($revisionId)->firstOrFail();

                return response()->json(["data" => ["id" => $item->id, "title" => $item->title, "version" => $item->version,
                    "body" => $storage->readRevision($item), "current_version" => $record->version]]);
            }
            $data = $request->validated();
            if (isset($data["before"])) {
                $query->where("version", "<", $data["before"]);
            }
            $items = $query->orderByDesc("version")->limit(51)->get(["id", "version", "base_version", "title", "operation", "actor_id", "created_at", "updated_at"]);

            return response()->json(["data" => ["current_version" => $record->version,
                "revisions" => $items->take(50)->values(), "more" => $items->count() > 50]]);
        }, true);
    }
}
