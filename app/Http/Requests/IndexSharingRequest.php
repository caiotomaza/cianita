<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class IndexSharingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'folder_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
