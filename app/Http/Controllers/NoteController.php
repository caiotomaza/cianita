<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Vault;
use App\Services\Identity\AccessResolver;
use App\Services\Notes\NoteWriteService;
use App\Support\NoteReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NoteController extends Controller
{
    public function __construct(private readonly NoteWriteService $storage) {}

    public function index(Request $request, Vault $vault): JsonResponse
    {
        return AccessResolver::withVault($request->user(), $vault->id, 'read', fn (Vault $locked): JsonResponse => response()->json([
            'data' => $locked->notes()->where('version', '>=', 1)->orderBy('title')
                ->get(['id', 'vault_id', 'title', 'folder_id', 'version', 'updated_at']),
        ]));
    }

    public function show(Request $request, Vault $vault, string $note): JsonResponse
    {
        return AccessResolver::withVault($request->user(), $vault->id, 'read', function (Vault $locked) use ($note): JsonResponse {
            $record = $this->findNote($locked, $note);

            return response()->json(['data' => array_merge(
                $record->toArray(),
                ['body' => $this->storage->read($record)],
            )]);
        });
    }

    public function store(Request $request, Vault $vault): JsonResponse
    {
        Gate::authorize('update', $vault);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:1000000'],
        ]);

        return response()->json(['data' => $this->storage->write(
            $vault, null, $data['title'], $data['body'] ?? '', null, $request->user(), $request->header('Idempotency-Key'),
        )], 201);
    }

    public function update(Request $request, Vault $vault, string $note): JsonResponse
    {
        Gate::authorize('update', $vault);
        $note = $this->findNote($vault, $note);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:1000000'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json(['data' => $this->storage->write(
            $vault, $note, $data['title'], $data['body'] ?? '', (int) $data['version'], $request->user(), $request->header('Idempotency-Key'),
        )]);
    }

    public function destroy(Request $request, Vault $vault, string $note): JsonResponse
    {
        Gate::authorize('update', $vault);
        $note = $this->findNote($vault, $note);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $this->storage->archive($note, (int) $data['version'], false, $request->user());

        return response()->json(['message' => 'Nota arquivada.']);
    }

    public function restore(Request $request, Vault $vault, string $note): JsonResponse
    {
        Gate::authorize('update', $vault);
        $record = $this->findNote($vault, $note, true);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        abort_unless($record->trashed(), 409, 'Nota não está arquivada.');

        return response()->json(['data' => $this->storage->archive($record, (int) $data['version'], true, $request->user())]);
    }

    // Somente após autorização da ação no cofre. Não resolver nota globalmente.
    private function findNote(Vault $vault, string $reference, bool $includeArchived = false): Note
    {
        $id = NoteReference::canonicalUuid($reference);
        abort_if($id === null, 404);

        $query = $vault->notes()->where('version', '>=', 1);
        if ($includeArchived) {
            $query->withTrashed();
        }
        $note = $query->whereKey($id)->first();
        abort_if($note === null, 404);

        return $note;
    }
}
