<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ManageAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('administer', User::class) === true;
    }

    public function rules(): array
    {
        $rules = ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'],
            'is_instance_admin' => ['prohibited'], 'is_active' => ['prohibited'], 'credential_epoch' => ['prohibited']];
        if ($this->isMethod('post')) {
            $rules['password'] = ['required', 'string', 'min:12', 'confirmed'];
        } else {
            $rules['password'] = ['prohibited'];
        }

        return $rules;
    }
}
