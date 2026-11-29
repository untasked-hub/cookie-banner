<?php

namespace App\Models;

use Database\Factories\ConsentEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentEvent extends Model
{
    /** @use HasFactory<ConsentEventFactory> */
    use HasFactory;

    public const ACTIONS = ['accept_all', 'reject_all', 'custom', 'dismiss', 'gpc_auto', 'withdraw'];

    public const DEVICES = ['desktop', 'mobile', 'tablet'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cookie_site_id',
        'action',
        'accepted_categories',
        'rejected_categories',
        'compliance_mode',
        'device_type',
        'country_code',
        'page_path',
        'visitor_hash',
        'consent_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_categories' => 'array',
            'rejected_categories' => 'array',
            'consent_version' => 'integer',
        ];
    }

    // An event links to a snapshot by site and consent version.
    public function snapshot(): ?BannerSnapshot
    {
        return BannerSnapshot::query()
            ->where('cookie_site_id', $this->cookie_site_id)
            ->where('version', $this->consent_version)
            ->first();
    }

    public function cookieSite(): BelongsTo
    {
        return $this->belongsTo(CookieSite::class);
    }
}
