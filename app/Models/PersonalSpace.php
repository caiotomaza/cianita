<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalSpace extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    public function vaults(): HasMany
    {
        return $this->hasMany(Vault::class, 'owner_id', 'user_id')->whereNull('collective_space_id');
    }
}
