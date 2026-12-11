<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activeNow() === true;
    }

    public function rules(): array
    {
        $rules = ['tree_version' => ['required', 'integer', 'min:0', 'max:2147483647']];
        $action = $this->route('action', 'create');
        if ($action !== 'create') {
            $rules['version'] = ['required', 'integer', 'min:1', 'max:2147483647'];
        }
        if (in_array($action, ['create', 'rename'], true)) {
            $rules['folder_name'] = ['required', 'string', 'max:240'];
        }
        if (in_array($action, ['create', 'move', 'move-note'], true)) {
            $rules['parent_id'] = ['present', 'nullable', 'integer', 'min:1'];
        }
        if (in_array($action, ['rename', 'move', 'move-note'], true)) {
            $rules['confirm'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }
}
