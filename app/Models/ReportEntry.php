<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReportEntry extends Model
{
    public const VISIBILITY_PRIVATE = 'PRIVATE';

    public const VISIBILITY_LINK = 'LINK';

    public const VISIBILITY_PUBLIC = 'PUBLIC';

    protected $attributes = ['no_activity' => false, 'visibility' => self::VISIBILITY_PRIVATE];

    protected $fillable = ['report_id', 'indicator_id', 'source_entry_id', 'definition', 'required', 'no_activity', 'rows', 'explanation', 'responsible_name', 'visibility', 'share_token'];

    protected function casts(): array
    {
        return ['definition' => 'array', 'rows' => 'array', 'required' => 'boolean', 'no_activity' => 'boolean'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(UnitReport::class, 'report_id');
    }

    public function sourceEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_entry_id');
    }

    public function effectiveRows(): array
    {
        return $this->rows;
    }

    public function effectiveNoActivity(): bool
    {
        return $this->no_activity;
    }

    public function isShareable(): bool
    {
        return in_array($this->visibility, [self::VISIBILITY_LINK, self::VISIBILITY_PUBLIC], true)
            && filled($this->share_token);
    }

    public function updateVisibility(string $visibility): void
    {
        $this->visibility = $visibility;
        // Switching back to PRIVATE clears the token so previously distributed links immediately stop working.
        $this->share_token = $visibility === self::VISIBILITY_PRIVATE
            ? null
            : ($this->share_token ?: Str::random(40));
        $this->save();
    }

    public function shareUrl(): ?string
    {
        return $this->isShareable()
            ? route('shared-entries.show', ['token' => $this->share_token])
            : null;
    }
}
