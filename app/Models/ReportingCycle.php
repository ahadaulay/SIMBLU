<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportingCycle extends Model
{
    protected $fillable = ['collection_id', 'year', 'frequency', 'created_by'];

    // Period labels show the collection name, so load it with every cycle to avoid one query per row.
    protected $with = ['collection'];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(DataCollection::class, 'collection_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(ReportingPeriod::class, 'cycle_id');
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
            $inner->whereHas('collection', fn (Builder $collectionQuery) => $collectionQuery->accessibleBy($user))
                ->orWhere(function (Builder $legacy) use ($user): void {
                    $legacy->whereNull('collection_id')
                        ->where('reporting_cycles.created_by', $user->id);
                });
        });
    }

    public function getFrequencyLabelAttribute(): string
    {
        return match ($this->frequency) {
            'MONTHLY' => 'Bulanan',
            'SEMESTERLY' => 'Semesteran',
            'YEARLY' => 'Tahunan',
            default => 'Triwulanan',
        };
    }
}
