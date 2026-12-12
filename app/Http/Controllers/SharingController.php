<?php

namespace App\Http\Controllers;

use App\Models\Vault;
use App\Services\Identity\SharingInventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SharingController extends Controller
{
    public function __construct(private readonly SharingInventory $sharing) {}

    public function index(Request $request, Vault $vault, ?int $folder = null): JsonResponse|View
    {
        $data = $this->sharing->overview($request->user(), $vault->id, $folder);

        return $request->is('api/*') ? response()->json(['data' => $data]) : view('vaults.sharing', ['sharing' => $data]);
    }
}
