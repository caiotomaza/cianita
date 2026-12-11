<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferVaultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transfer', $this->route('vault')) === true;
    }

    public function rules(): array
    {
        return [
            'recipient_email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'confirm_transfer' => ['accepted'],
        ];
    }
}
