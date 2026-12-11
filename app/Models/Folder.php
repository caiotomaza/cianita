<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Folder extends Model
{
    protected $fillable = ['vault_id', 'parent_id', 'name', 'name_key', 'version', 'archived_at'];

    protected function casts(): array
    {
        return ['vault_id' => 'integer', 'parent_id' => 'integer', 'version' => 'integer', 'archived_at' => 'datetime'];
    }
}
