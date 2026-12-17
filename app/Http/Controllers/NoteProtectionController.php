<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNoteProtectionRequest;
use App\Models\User;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\NoteWriteService;
use App\Support\NoteReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class NoteProtectionController extends Controller
{
    public function __invoke(UpdateNoteProtectionRequest $request, Vault $vault, string $note, NoteWriteService $storage): JsonResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $id = NoteReference::canonicalUuid($note);
        abort_if($id === null, 404);
        $result = AccessResolver::withVault($actor, $vault->id, "transfer", function (Vault $locked) use ($actor, $id, $data, $storage): array {
            abort_unless($locked->owner_id === $actor->id, 403);
            $record = $locked->notes()->whereKey($id)->where("version", ">=", 1)->lockForUpdate()->firstOrFail();
            abort_if($record->original_sha256 !== null, 422, "A proteção desta revisão é exclusiva de notas Markdown.");
            abort_if($record->version !== (int) $data["version"] || $record->version >= 2147483647 || $storage->hasPending($record), 409, "Atualize a nota; há conflito ou gravação pendente.");
            if ($data["kind"] === "password") {
                $fresh = User::query()->whereKey($actor->id)->firstOrFail();
                if (! Hash::check($data["password"], $fresh->password)) {
                    throw ValidationException::withMessages(["password" => "Credenciais inválidas."]);
                }
            } else {
                abort_if($record->password_locked, 423, "Desbloqueie a nota primeiro.");
            }
            $field = $data["kind"] === "edit" ? "edit_locked" : "password_locked";
            $enabled = (bool) $data["enabled"];
            if ($record->{$field} !== $enabled) {
                $record->{$field} = $enabled;
                $record->version++;
                $record->save();
            }
            return ["id" => $record->id, "vault_id" => $locked->id, "version" => $record->version,
                "edit_locked" => $record->edit_locked, "password_locked" => $record->password_locked];
        });
        Log::notice("note_protection_event", ["actor_id" => $actor->id, "vault_id" => $vault->id, "note_id" => $id, "kind" => $data["kind"], "enabled" => (bool) $data["enabled"]]);
        return response()->json(["data" => $result]);
    }
}
