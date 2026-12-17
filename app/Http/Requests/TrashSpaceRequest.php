<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class TrashSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'string', 'max:512'],
        ];
    }
}
