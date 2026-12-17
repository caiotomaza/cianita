<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activeNow() === true;
    }

    protected function getRedirectUrl(): string
    {
        if ($this->route('group') !== null && $this->route('action') !== 'respond') {
            return route('groups.show', $this->route('group'));
        }
        return route('groups.index');
    }

    public function rules(): array
    {
        return match ($this->route('action', 'create')) {
            'create', 'rename' => ['name' => ['required', 'string', 'min:1', 'max:120']],
            'invite' => ['email' => ['required', 'email', 'max:255']],
            'respond' => ['invitation_id' => ['required', 'uuid'], 'decision' => ['required', 'in:accept,decline']],
            'revoke-invite' => ['invitation_id' => ['required', 'uuid']],
            'remove' => ['target_id' => ['required', 'integer', 'min:1']],
            'change-role' => ['target_id' => ['required', 'integer', 'min:1'], 'role' => ['required', 'in:manager,member']],
            'transfer' => ['target_id' => ['required', 'integer', 'min:1'], 'password' => ['required', 'string'], 'confirm_transfer' => ['accepted']],
            'associate' => ['vault_id' => ['required', 'integer', 'min:1']],
            default => [],
        };
    }
}
