<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class TransferHistoryController
{
    public function progress(\App\Services\Notes\TransferProgress $progress): JsonResponse
    {
        return response()->json(['data' => $progress->read()]);
    }

    public function cancel(\App\Services\Notes\TransferProgress $progress): JsonResponse
    {
        $progress->cancel();

        return response()->json(['data' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        $rows = DB::table('transfer_history')->where('user_id', $request->user()->id)
            ->orderByDesc('id')->limit(200)->pluck('payload');

        return response()->json(['data' => $rows->map(fn ($value) => json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255', 'not_regex:~[\\\\/\x00-\x1f]~'],
            'direction' => ['required', 'in:Upload,Download'],
            'status' => ['required', 'in:done,failed,cancelled,running,queued'],
            'size' => ['nullable', 'integer', 'min:0'],
            'processed' => ['required', 'integer', 'min:0'],
            'confirmed' => ['required', 'integer', 'min:0'],
            'total' => ['nullable', 'integer', 'min:0'],
        ]);
        DB::table('transfer_history')->upsert([
            'user_id' => $request->user()->id,
            'operation' => $data['operation'],
            'payload' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
        ], ['user_id', 'operation'], ['payload']);

        return response()->json(['data' => true]);
    }
}
