<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class BannerSnapshot extends Model
{
    protected $fillable = ['cookie_site_id', 'version', 'config', 'change_note'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'config' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $snapshot): void {
            if ($snapshot->exists && $snapshot->isDirty()) {
                throw new LogicException('Published banner snapshots are immutable.');
            }
        });
    }

    public function cookieSite(): BelongsTo
    {
        return $this->belongsTo(CookieSite::class);
    }

    public static function snapshotFor(CookieSite $site, ?string $changeNote = null): self
    {
        return $site->snapshots()->firstOrCreate(
            ['version' => $site->consent_version],
            ['config' => $site->toEmbedConfig(), 'change_note' => $changeNote],
        );
    }
}
