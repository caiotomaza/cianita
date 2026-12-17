<?php

namespace App\Http\Controllers;

use App\Http\Requests\GroupRequest;
use App\Services\Identity\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function __construct(private readonly GroupService $groups) {}

    public function index(Request $request): JsonResponse|View
    {
        $overview = $this->groups->overview($request->user());

        return $request->is('api/*') ? response()->json($overview) : view('groups.index', $overview + ['selected' => null]);
    }

    public function show(Request $request, int $group): JsonResponse|View
    {
        $selected = $this->groups->details($request->user(), $group);
        if ($request->is('api/*')) {
            return response()->json(['data' => $selected]);
        }

        return view('groups.index', ['selected' => $selected, 'data' => [], 'invitations' => [], 'admin_data' => []]);
    }

    public function inspect(Request $request, int $group): JsonResponse|View
    {
        $selected = $this->groups->details($request->user(), $group, true);
        return $request->is('api/*') ? response()->json(['data' => $selected])
            : view('groups.index', ['selected' => $selected, 'data' => [], 'invitations' => [], 'admin_data' => []]);
    }

    public function store(GroupRequest $request): JsonResponse|RedirectResponse
    {
        $id = $this->groups->create($request->user(), $request->validated('name'));

        return $request->is('api/*') ? response()->json(['data' => ['id' => $id]], 201)
            : redirect()->route('groups.show', $id)->with('status', 'Grupo criado.');
    }

    public function action(GroupRequest $request, int $group, string $action): JsonResponse|RedirectResponse
    {
        $this->groups->action($request->user(), $group, $action, $request->validated());

        if ($request->is('api/*')) {
            return response()->json(['data' => ['ok' => true]]);
        }
        $destination = in_array($action, ['respond', 'leave', 'archive'], true)
            ? redirect()->route('groups.index') : redirect()->route('groups.show', $group);
        return $destination->with('status', 'Operação concluída.');
    }
}
