<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndicatorCategory extends Model
{
    protected $attributes = ['active' => true];

    protected $fillable = ['group_id', 'code', 'name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(IndicatorGroup::class, 'group_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(Indicator::class, 'category_id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereHas('group', fn (Builder $groupQuery) => $groupQuery->accessibleBy($user));
    }
}
