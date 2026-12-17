<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProfileAvatarRequest;
use App\Services\Identity\GroupService;
use App\Services\Identity\ProfileAvatar;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ProfileAvatarController extends Controller
{
    public function admin(int $account): Response
    {
        abort_unless(\App\Models\User::query()->whereNull('removed_at')->whereKey($account)->exists(), 404);

        return $this->image(ProfileAvatar::read($account));
    }

    public function show(Request $request): Response
    {
        return $this->image(ProfileAvatar::read($request->user()->id));
    }

    public function member(Request $request, int $group, int $account, GroupService $groups): Response
    {
        return $this->image($groups->memberAvatar($request->user(), $group, $account));
    }

    public function store(StoreProfileAvatarRequest $request): JsonResponse
    {
        try {
            $bytes = ProfileAvatar::validate($request->input("image"));
        } catch (InvalidArgumentException) {
            return response()->json(["message" => "Imagem PNG inválida ou não suportada."], 422);
        }
        $this->mutate($request, fn (int $id) => ProfileAvatar::write($id, $bytes));
        return response()->json(["data" => ["has_avatar" => true]]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->mutate($request, fn (int $id) => ProfileAvatar::remove($id));
        return response()->json(["data" => ["has_avatar" => false]]);
    }

    private function mutate(Request $request, \Closure $operation): void
    {
        DB::transaction(function () use ($request, $operation): void {
            if (DB::getDriverName() === "pgsql") {
                DB::select("SELECT pg_advisory_xact_lock(2147439121)");
            }
            abort_unless($request->user()->activeNow(), 403);
            $operation($request->user()->id);
        });
    }

    private function image(?string $bytes): Response
    {
        abort_if($bytes === null, 404);
        return response($bytes, 200, ["Content-Type" => "image/png", "Cache-Control" => "private, no-store", "X-Content-Type-Options" => "nosniff"]);
    }
}
