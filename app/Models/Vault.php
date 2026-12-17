<?php

namespace App\Models;

use App\Services\Identity\AccessResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vault extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'owner_id'];

    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'purged_at' => 'datetime'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vault_user')->withPivot('role')->withTimestamps();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return AccessResolver::visibleVaults($query, $user);
    }
}
