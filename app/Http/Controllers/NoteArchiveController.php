<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveNoteRequest;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\NoteWriteService;
use App\Support\NoteReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class NoteArchiveController extends Controller
{
    public function index(Request $request, Vault $vault): View
    {
        $actor = $request->user();
        return AccessResolver::withVault($actor, $vault->id, "read", function (Vault $locked) use ($actor): View {
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $query = $locked->notes()->getQuery()->onlyTrashed()->whereNull("trash_batch")->whereNotExists(fn ($q) => $q->selectRaw("1")->from("folders as parent")->whereColumn("parent.id", "notes.folder_id")->whereColumn("parent.vault_id", "notes.vault_id")->whereNotNull("parent.archived_at"))->where("deleted_at", ">", now()->subDays(\App\Services\Notes\TrashRetention::DAYS))->where("version", ">=", 1);
            $notes = AccessResolver::filterNotes($query, $snapshot, "read")->orderByDesc("deleted_at")->orderBy("id")->paginate(50);
            return view("vaults.archive", ["vaultId" => $locked->id, "vaultName" => $snapshot["name"], "notes" => $notes,
                "snapshot" => $snapshot]);
        }, true);
    }

    public function restore(ArchiveNoteRequest $request, Vault $vault, string $note, NoteWriteService $storage): RedirectResponse
    {
        $actor = $request->user();
        AccessResolver::withVault($actor, $vault->id, "restore", function (Vault $locked) use ($actor, $note, $request, $storage): void {
            $data = $request->validated();
            $id = NoteReference::canonicalUuid($note);
            abort_if($id === null, 404);
            $snapshot = AccessResolver::snapshot($actor, $locked->id);
            $record = AccessResolver::filterNotes($locked->notes()->getQuery()->onlyTrashed()->where("version", ">=", 1), $snapshot, "read")->whereKey($id)->firstOrFail();
            abort_unless(AccessResolver::scopeAllows($snapshot, "restore", $record->folder_id), 403);
            $storage->archive($record, (int) $data["version"], true, $actor);
        }, true);
        return redirect()->route("archive.index", $vault)->with("status", "Nota restaurada.");
    }
}
