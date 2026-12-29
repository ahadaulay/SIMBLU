<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_SUPERADMIN = 'SUPERADMIN';

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_UNIT = 'UNIT';

    public const ROLE_PIMPINAN = 'PIMPINAN';

    public const ROLES = [
        self::ROLE_SUPERADMIN,
        self::ROLE_ADMIN,
        self::ROLE_UNIT,
        self::ROLE_PIMPINAN,
    ];

    public const ROLE_LABELS = [
        self::ROLE_SUPERADMIN => 'Superadmin',
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_UNIT => 'Unit',
        self::ROLE_PIMPINAN => 'Pimpinan',
    ];

    protected $attributes = ['active' => true];

    protected $fillable = ['name', 'email', 'password', 'username', 'role', 'unit_id', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function permittedIndicatorGroups(): BelongsToMany
    {
        return $this->belongsToMany(IndicatorGroup::class, 'indicator_group_user')
            ->withPivot('granted_by')
            ->withTimestamps();
    }

    public function permittedDataCollections(): BelongsToMany
    {
        return $this->belongsToMany(DataCollection::class, 'data_collection_user')
            ->withPivot('granted_by')
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasReportingRole([self::ROLE_SUPERADMIN]);
    }

    public function isAdmin(): bool
    {
        return $this->hasReportingRole([self::ROLE_ADMIN]);
    }

    public function hasReportingRole(array $roles): bool
    {
        return $this->active && in_array($this->role, $roles, true)
            && ($this->role !== self::ROLE_UNIT || ($this->unit_id && $this->unit?->active));
    }
}
