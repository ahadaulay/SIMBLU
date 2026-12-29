<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Indicator extends Model
{
    protected $attributes = ['version' => 1, 'active' => true, 'satudata_public' => false, 'requires_attachment' => false, 'requires_explanation' => false, 'ratio_scale' => 1, 'form_type' => 'SINGLE', 'aggregation' => 'SUM', 'direction' => 'NEUTRAL'];

    protected $fillable = ['category_id', 'code', 'name', 'description', 'satudata_topic', 'satudata_keywords', 'form_type', 'aggregation', 'direction', 'result_field', 'denominator_field', 'ratio_scale', 'requires_attachment', 'requires_explanation', 'active', 'satudata_public', 'version', 'fields', 'items', 'created_by'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'items' => 'array', 'active' => 'boolean', 'satudata_public' => 'boolean', 'requires_attachment' => 'boolean', 'requires_explanation' => 'boolean', 'ratio_scale' => 'float'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IndicatorCategory::class, 'category_id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin() || $user->role === User::ROLE_PIMPINAN) {
            return $query;
        }

        if ($user->role === User::ROLE_UNIT) {
            return $query->whereIn(
                'indicators.id',
                IndicatorAssignment::where('unit_id', $user->unit_id)->select('indicator_id')
            );
        }

        if (! $user->isAdmin()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $inner) use ($user): void {
            $inner->whereHas('category.group', fn (Builder $groupQuery) => $groupQuery->accessibleBy($user))
                ->orWhere(function (Builder $legacy) use ($user): void {
                    $legacy->where('indicators.created_by', $user->id)
                        ->whereDoesntHave('category.group');
                });
        });
    }

    public function definition(): array
    {
        return array_merge($this->only(['code', 'name', 'description', 'satudata_topic', 'satudata_keywords', 'satudata_public', 'version', 'form_type', 'aggregation', 'direction', 'result_field', 'denominator_field', 'ratio_scale', 'requires_attachment', 'requires_explanation', 'fields', 'items']), ['category' => $this->category->name]);
    }

    /**
     * Fingerprint structural fields so editing only SatuData index fields does not bump version.
     */
    public static function structuralSignature(array $attributes, array $fields, array $items): array
    {
        return [
            'category_id' => (int) ($attributes['category_id'] ?? 0),
            'code' => (string) ($attributes['code'] ?? ''),
            'name' => (string) ($attributes['name'] ?? ''),
            'description' => $attributes['description'] ?? null,
            'form_type' => (string) ($attributes['form_type'] ?? 'SINGLE'),
            'aggregation' => (string) ($attributes['aggregation'] ?? 'SUM'),
            'direction' => (string) ($attributes['direction'] ?? 'NEUTRAL'),
            'result_field' => (string) ($attributes['result_field'] ?? ''),
            'denominator_field' => ($attributes['denominator_field'] ?? '') ?: null,
            'ratio_scale' => (float) ($attributes['ratio_scale'] ?? 1),
            'requires_attachment' => (bool) ($attributes['requires_attachment'] ?? false),
            'requires_explanation' => (bool) ($attributes['requires_explanation'] ?? false),
            'fields' => $fields,
            'items' => $items,
        ];
    }

    public static function partIdentity(array $part): string
    {
        return $part['identity'] ?? 'legacy:'.$part['code'];
    }
}
