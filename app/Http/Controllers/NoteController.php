<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Http\Requests\ArchiveNoteRequest;
use App\Models\Note;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\NoteWriteService;
use App\Support\NoteReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function __construct(private readonly NoteWriteService $storage) {}

    public function index(Request $request, Vault $vault): JsonResponse
    {
        return AccessResolver::withVault($request->user(), $vault->id, "read", function (Vault $locked) use ($request): JsonResponse {
            $snapshot = AccessResolver::snapshot($request->user(), $locked->id);
            abort_if($snapshot === null, 403);
            $notes = AccessResolver::filterNotes($locked->notes()->getQuery()->where("version", ">=", 1), $snapshot, "read")
                ->orderBy("title")->get(["id", "vault_id", "title", "folder_id", "version", "updated_at", "original_sha256", "original_size", "edit_locked", "password_locked"]);

            return response()->json(["data" => $notes->map(fn (Note $note): array => $note->toArray() + [
                "can_edit" => $note->original_sha256 === null && ! $note->edit_locked && ! $note->password_locked && AccessResolver::scopeAllows($snapshot, "write", $note->folder_id),
                "can_archive" => AccessResolver::scopeAllows($snapshot, "archive", $note->folder_id)])]);
        }, true);
    }

    public function show(Request $request, Vault $vault, string $note): JsonResponse
    {
        return AccessResolver::withVault($request->user(), $vault->id, "read", function (Vault $locked) use ($request, $note): JsonResponse {
            $record = $this->findNote($request, $locked, $note, "read");

            if ($record->password_locked) {
                return response()->json(["data" => $record->only(["id", "vault_id", "title", "folder_id", "version", "updated_at", "edit_locked", "password_locked"]) + [
                    "body" => "", "can_edit" => false, "can_archive" => AccessResolver::noteAllows($request->user(), $record, "archive")]]);
            }
            $document = null;
            if ($record->original_sha256 !== null) {
                try {
                    $path = (new \App\Services\Notes\DurableMarkdown)->verifiedOriginal($record->originalPath(), $record->original_sha256, $record->original_size);
                    $document = \App\Services\Notes\DocumentPreview::describe($path, $record->title, \App\Services\Notes\ImportCapacity::budget()["bytes"]);
                } catch (\Throwable) { $document = ["kind" => "unavailable"]; }
            }
            return response()->json(["data" => $record->toArray() + ["document" => $document, "body"  => $this->storage->read($record),
                "can_edit" => $record->original_sha256 === null && ! $record->edit_locked && AccessResolver::noteAllows($request->user(), $record, "write"),
                "can_archive" => AccessResolver::noteAllows($request->user(), $record, "archive")]]);
        }, true);
    }

    public function store(StoreNoteRequest $request, Vault $vault): JsonResponse
    {
        abort_unless(AccessResolver::any(AccessResolver::snapshot($request->user(), $vault->id), "create"), 403);
        abort_if(strlen($request->getContent()) > \App\Services\Notes\ImportCapacity::budget()["bytes"], 413, "Capacidade insuficiente para edição.");
        $data = $request->validated();

        return response()->json(["data" => $this->storage->write(
            $vault, null, $data["title"], $data["body"] ?? "", null, $request->user(), $request->header("Idempotency-Key"),
            isset($data["folder_id"]) ? (int) $data["folder_id"] : null,
        )->toArray() + ["can_edit" => true]], 201);
    }

    public function update(UpdateNoteRequest $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, "write");
        abort_if(strlen($request->getContent()) > \App\Services\Notes\ImportCapacity::budget()["bytes"], 413, "Capacidade insuficiente para edição.");
        $data = $request->validated();

        return response()->json(["data" => $this->storage->write(
            $vault, $record, $data["title"], $data["body"] ?? "", (int) $data["version"], $request->user(), $request->header("Idempotency-Key"),
        )->toArray() + ["can_edit" => true]]);
    }

    public function destroy(ArchiveNoteRequest $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, "archive");
        $data = $request->validated();
        $this->storage->archive($record, (int) $data["version"], false, $request->user());

        return response()->json(["message" => "Nota enviada à lixeira."]);
    }

    public function restore(ArchiveNoteRequest $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, "restore", true);
        $data = $request->validated();
        abort_unless($record->trashed(), 409, "Nota não está na lixeira.");

        return response()->json(["data" => $this->storage->archive($record, (int) $data["version"], true, $request->user())]);
    }

    private function findNote(Request $request, Vault $vault, string $reference, string $ability, bool $includeArchived = false): Note
    {
        $snapshot = AccessResolver::snapshot($request->user(), $vault->id);
        abort_unless(AccessResolver::any($snapshot, $ability), 403);
        $id = NoteReference::canonicalUuid($reference);
        abort_if($id === null, 404);
        $query = $vault->notes()->getQuery()->where("version", ">=", 1);
        if ($includeArchived) {
            $query->withTrashed();
        }

        $record = AccessResolver::filterNotes($query, $snapshot, "read")->whereKey($id)->firstOrFail();
        abort_unless(AccessResolver::scopeAllows($snapshot, $ability, $record->folder_id), 403);

        return $record;
    }
}
