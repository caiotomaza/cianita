<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ArchiveNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
