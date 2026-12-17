<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class EntryImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filename' => ['required', 'string', 'max:240'],
            'folder_id' => ['nullable', 'integer', 'min:1'],
            'file' => ['required', 'file'],
        ];
    }
}
