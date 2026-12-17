<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateNoteProtectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:edit,password'],
            'enabled' => ['required', 'boolean'],
            'version' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'password' => ['required_if:kind,password', 'nullable', 'string', 'max:1024'],
        ];
    }
}
