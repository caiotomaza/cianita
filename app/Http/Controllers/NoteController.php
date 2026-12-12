<?php

namespace App\Http\Controllers;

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
        return AccessResolver::withVault($request->user(), $vault->id, 'read', function (Vault $locked) use ($request): JsonResponse {
            $snapshot = AccessResolver::snapshot($request->user(), $locked->id);
            abort_if($snapshot === null, 403);
            $notes = AccessResolver::filterNotes($locked->notes()->getQuery()->where('version', '>=', 1), $snapshot, 'read')
                ->orderBy('title')->get(['id', 'vault_id', 'title', 'folder_id', 'version', 'updated_at']);

            return response()->json(['data' => $notes->map(fn (Note $note): array => $note->toArray() + [
                'can_edit' => AccessResolver::scopeAllows($snapshot, 'write', $note->folder_id)])]);
        }, true);
    }

    public function show(Request $request, Vault $vault, string $note): JsonResponse
    {
        return AccessResolver::withVault($request->user(), $vault->id, 'read', function (Vault $locked) use ($request, $note): JsonResponse {
            $record = $this->findNote($request, $locked, $note, 'read');

            return response()->json(['data' => $record->toArray() + ['body' => $this->storage->read($record),
                'can_edit' => AccessResolver::noteAllows($request->user(), $record, 'write')]]);
        }, true);
    }

    public function store(Request $request, Vault $vault): JsonResponse
    {
        abort_unless(AccessResolver::any(AccessResolver::snapshot($request->user(), $vault->id), 'create'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:1000000'],
            'folder_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json(['data' => $this->storage->write(
            $vault, null, $data['title'], $data['body'] ?? '', null, $request->user(), $request->header('Idempotency-Key'),
            isset($data['folder_id']) ? (int) $data['folder_id'] : null,
        )->toArray() + ['can_edit' => true]], 201);
    }

    public function update(Request $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, 'write');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:1000000'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json(['data' => $this->storage->write(
            $vault, $record, $data['title'], $data['body'] ?? '', (int) $data['version'], $request->user(), $request->header('Idempotency-Key'),
        )->toArray() + ['can_edit' => true]]);
    }

    public function destroy(Request $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, 'archive');
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $this->storage->archive($record, (int) $data['version'], false, $request->user());

        return response()->json(['message' => 'Nota arquivada.']);
    }

    public function restore(Request $request, Vault $vault, string $note): JsonResponse
    {
        $record = $this->findNote($request, $vault, $note, 'restore', true);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        abort_unless($record->trashed(), 409, 'Nota não está arquivada.');

        return response()->json(['data' => $this->storage->archive($record, (int) $data['version'], true, $request->user())]);
    }

    private function findNote(Request $request, Vault $vault, string $reference, string $ability, bool $includeArchived = false): Note
    {
        $snapshot = AccessResolver::snapshot($request->user(), $vault->id);
        abort_unless(AccessResolver::any($snapshot, $ability), 403);
        $id = NoteReference::canonicalUuid($reference);
        abort_if($id === null, 404);
        $query = $vault->notes()->getQuery()->where('version', '>=', 1);
        if ($includeArchived) {
            $query->withTrashed();
        }

        // Alvo legível sem escrita: 403; alvo invisível ou ausente: 404.
        $record = AccessResolver::filterNotes($query, $snapshot, 'read')->whereKey($id)->firstOrFail();
        abort_unless(AccessResolver::scopeAllows($snapshot, $ability, $record->folder_id), 403);

        return $record;
    }
}
