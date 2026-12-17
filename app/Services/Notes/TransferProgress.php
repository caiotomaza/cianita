<?php

namespace App\Services\Notes;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class TransferProgress
{
    private ?string $key;

    public function __construct(Request $request)
    {
        $operation = $request->input('operation');
        abort_if($operation !== null && (! is_string($operation) || ! Str::isUuid($operation)), 422);
        $this->key = $operation ? 'transfer:'.$request->user()->id.':'.$operation : null;
    }

    public function cancel(): void
    {
        abort_unless($this->key, 422);
        Cache::put($this->key.':cancel', true, 3600);
    }

    public function read(): ?array
    {
        abort_unless($this->key, 422);

        return Cache::get($this->key);
    }

    public function check(?int $processed = null, ?int $total = null): void
    {
        if (! $this->key) {
            return;
        }
        abort_if(Cache::has($this->key.':cancel'), 409, 'Transferência interrompida.');
        if ($processed !== null) {
            Cache::put($this->key, compact('processed', 'total'), 600);
        }
    }
}
