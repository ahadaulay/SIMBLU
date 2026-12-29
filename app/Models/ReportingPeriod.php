<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportingPeriod extends Model
{
    protected $fillable = ['cycle_id', 'year', 'quarter', 'deadline', 'status'];

    // The label needs the cycle and its collection, so load them with every period to avoid one query per row.
    protected $with = ['cycle'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'quarter' => 'integer', 'deadline' => 'date'];
    }

    public function getLabelAttribute(): string
    {
        $label = match ($this->cycle?->frequency) {
            'MONTHLY' => $this->monthLabel().' '.$this->year,
            'SEMESTERLY' => 'Semester '.$this->quarter.' / '.$this->year,
            'YEARLY' => 'Tahun '.$this->year,
            default => 'TW '.$this->quarter.' / '.$this->year,
        };
        $cycle = $this->cycle;
        $collection = $cycle && ($cycle->relationLoaded('collection') || $cycle->collection_id)
            ? $cycle->collection?->name
            : null;

        // Several data collections can share a year, so the name keeps their periods apart.
        return $collection ? $collection.' · '.$label : $label;
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(ReportingCycle::class, 'cycle_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(UnitReport::class, 'period_id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin() || in_array($user->role, [User::ROLE_UNIT, User::ROLE_PIMPINAN], true)) {
            return $query;
        }

        if (! $user->isAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('cycle', fn (Builder $cycleQuery) => $cycleQuery->accessibleBy($user));
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin() || in_array($user->role, [User::ROLE_UNIT, User::ROLE_PIMPINAN], true)) {
            return true;
        }

        return $user->isAdmin()
            && self::query()->whereKey($this->id)->accessibleBy($user)->exists();
    }

    private function monthLabel(): string
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ][$this->quarter] ?? 'Periode '.$this->quarter;
    }
}
