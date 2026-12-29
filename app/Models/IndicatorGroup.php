<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndicatorGroup extends Model
{
    public const DEFAULT_NAME = 'Indikator Data Kinerja Layanan Unit';

    protected $fillable = ['name', 'created_by'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function permittedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'indicator_group_user')
            ->withPivot('granted_by')
            ->withTimestamps();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(IndicatorCategory::class, 'group_id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        if (! $user->isAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $inner) use ($user): void {
            $inner->where('indicator_groups.created_by', $user->id)
                ->orWhereHas('permittedUsers', fn (Builder $users) => $users->whereKey($user->id));
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $user->isAdmin()) {
            return false;
        }

        return (int) $this->created_by === (int) $user->id
            || $this->permittedUsers()->whereKey($user->id)->exists();
    }
}
