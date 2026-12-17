<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class IndexNoteHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'before' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ];
    }
}
