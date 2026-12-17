<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreSharingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'folder_id' => ['nullable', 'integer', 'min:1'],
            'email' => ['nullable', 'email', 'max:255', 'required_without:group_id', 'prohibits:group_id'],
            'group_id' => ['nullable', 'integer', 'min:1', 'required_without:email', 'prohibits:email'],
            'role' => ['required', 'in:viewer,editor,admin'],
            'abilities' => ['sometimes', 'array', 'max:3'],
            'abilities.*' => ['distinct', 'in:import,export,share'],
        ];
    }
}
