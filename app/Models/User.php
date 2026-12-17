<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'storage_limit_bytes'])]
#[Hidden(['password', 'remember_token', 'recovery_digests'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true, 'is_instance_admin' => false, 'credential_epoch' => 0];

    public function personalSpace(): HasOne
    {
        return $this->hasOne(PersonalSpace::class);
    }

    public function activeNow(): bool
    {
        return $this->is_active && self::query()->whereKey($this->getKey())
            ->where('is_active', true)->where('credential_epoch', $this->credential_epoch)->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'password_required' => 'boolean',
            'codes_requested' => 'boolean',
            'recovery_digests' => 'array',
            'is_active' => 'boolean',
            'is_instance_admin' => 'boolean',
            'credential_epoch' => 'integer',
        ];
    }
}
