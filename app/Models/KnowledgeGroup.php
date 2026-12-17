<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeGroup extends Model
{
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }
}
