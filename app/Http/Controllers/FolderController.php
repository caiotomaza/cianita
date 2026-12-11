<?php

namespace App\Http\Controllers;

use App\Http\Requests\FolderRequest;
use App\Models\Vault;
use App\Services\Notes\FolderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FolderController extends Controller
{
    public function __construct(private readonly FolderService $folders) {}

    public function index(Request $request, Vault $vault): JsonResponse|View
    {
        $data = $this->folders->overview($request->user(), $vault->id);

        return $request->is('api/*') ? response()->json(['data' => $data]) : view('folders.index', ['tree' => $data]);
    }

    public function renameVault(Request $request, Vault $vault): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'tree_version' => ['required', 'integer', 'min:0', 'max:2147483647']]);
        $result = $this->folders->renameVault($request->user(), $vault->id, $data['name'], (int) $data['tree_version']);

        return $request->is('api/*') ? response()->json(['data' => $result]) : redirect()->route('folders.index', $vault)->with('status', 'Cofre renomeado.');
    }

    public function store(FolderRequest $request, Vault $vault): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $folder = $this->folders->create($request->user(), $vault->id, $data + ['name' => $data['folder_name']]);

        return $request->is('api/*') ? response()->json(['data' => $folder], 201)
            : redirect()->route('folders.index', $vault)->with('status', 'Pasta criada.');
    }

    public function action(FolderRequest $request, Vault $vault, int $folder, string $action): JsonResponse|RedirectResponse|View
    {
        $data = $request->validated();
        $result = $this->folders->action($request->user(), $vault->id, $folder, $action, $data + ['name' => $data['folder_name'] ?? null]);

        return $this->respond($request, $vault, $result, $data, route('folders.action', [$vault, $folder, $action]));
    }

    public function moveNote(FolderRequest $request, Vault $vault, string $note): JsonResponse|RedirectResponse|View
    {
        $data = $request->validated();
        $result = $this->folders->moveNote($request->user(), $vault->id, $note, $data);

        return $this->respond($request, $vault, $result, $data, route('folders.note', [$vault, $note]));
    }

    private function respond(FolderRequest $request, Vault $vault, array $result, array $data, string $url): JsonResponse|RedirectResponse|View
    {
        if ($request->is('api/*')) {
            return response()->json(['data' => $result]);
        }
        if (isset($result['preview'])) {
            return view('folders.preview', ['vault' => $vault, 'impact' => $result['preview'], 'fields' => $data, 'url' => $url]);
        }

        return redirect()->route('folders.index', $vault)->with('status', 'Organização atualizada.');
    }
}
