<?php

namespace App\Models;

use Database\Factories\CookieSiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CookieSite extends Model
{
    /** @use HasFactory<CookieSiteFactory> */
    use HasFactory;

    public const COMPLIANCE_MODES = ['opt_in', 'opt_out', 'notice_only'];

    public const POSITIONS = ['bottom_left', 'bottom_right', 'bottom_bar', 'center_modal'];

    public const THEMES = ['light', 'dark', 'slate', 'emerald'];

    /**
     * @var list<string>
     */
    protected $hidden = ['owner_token'];

    protected $fillable = [
        'user_id',
        'owner_token',
        'public_key',
        'name',
        'domain',
        'compliance_mode',
        'position',
        'theme',
        'accent_color',
        'heading',
        'message',
        'accept_all_label',
        'reject_all_label',
        'customize_label',
        'save_preferences_label',
        'privacy_policy_url',
        'show_reject_all',
        'show_close_button',
        'respect_dnt',
        'respect_gpc',
        'auto_block_scripts',
        'consent_expiry_days',
        'consent_log_retention_days',
        'categories',
        'is_demo',
        'consent_version',
        'install_ping_at',
        'install_check_at',
        'install_check_status',
        'install_check_http_status',
        'install_check_detail',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_reject_all' => 'boolean',
            'show_close_button' => 'boolean',
            'respect_dnt' => 'boolean',
            'respect_gpc' => 'boolean',
            'auto_block_scripts' => 'boolean',
            'consent_expiry_days' => 'integer',
            'consent_log_retention_days' => 'integer',
            'categories' => 'array',
            'is_demo' => 'boolean',
            'consent_version' => 'integer',
            'install_ping_at' => 'datetime',
            'install_check_at' => 'datetime',
            'install_check_http_status' => 'integer',
        ];
    }

    public function installVerification(): array
    {
        return [
            'install_ping_at' => $this->install_ping_at?->toIso8601String(),
            'install_check_at' => $this->install_check_at?->toIso8601String(),
            'install_check_status' => $this->install_check_status,
            'install_check_http_status' => $this->install_check_http_status,
            'install_check_detail' => $this->install_check_detail,
            'install_status' => match (true) {
                $this->install_ping_at !== null, $this->install_check_status === 'snippet_found' => 'verified',
                $this->install_check_at === null => 'pending',
                default => 'check_failed',
            },
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (self $site) => BannerSnapshot::snapshotFor($site->refresh()));
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(BannerSnapshot::class);
    }

    public function applyBannerConfig(array $config): void
    {
        $this->getConnection()->transaction(function () use ($config): void {
            $this->increment('consent_version', 1, $config);
            BannerSnapshot::snapshotFor($this->refresh());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function consentEvents(): HasMany
    {
        return $this->hasMany(ConsentEvent::class);
    }

    public static function generatePublicKey(): string
    {
        return 'cb_'.Str::lower(Str::random(16));
    }

    /**
     * @return list<array{key: string, name: string, description: string, required: bool, enabled_by_default: bool, cookies: list<string>}>
     */
    public static function defaultCategories(): array
    {
        return [
            [
                'key' => 'necessary',
                'name' => 'Strictly Necessary',
                'description' => 'Essential for security, session integrity, and storing your consent choice.',
                'required' => true,
                'enabled_by_default' => true,
                'cookies' => ['cb_consent', 'XSRF-TOKEN', 'laravel_session'],
            ],
            [
                'key' => 'analytics',
                'name' => 'Analytics & Telemetry',
                'description' => 'Aggregated pageview and performance measurements to improve site reliability.',
                'required' => false,
                'enabled_by_default' => false,
                'cookies' => ['_ga', '_gid', 'plausible_flag'],
            ],
            [
                'key' => 'preferences',
                'name' => 'Functional Preferences',
                'description' => 'Remembers interface settings like theme, region, and dismissed notices.',
                'required' => false,
                'enabled_by_default' => false,
                'cookies' => ['ui_locale', 'ui_theme'],
            ],
            [
                'key' => 'marketing',
                'name' => 'Marketing & Attribution',
                'description' => 'Measures campaign attribution and limits repetitive ad impressions.',
                'required' => false,
                'enabled_by_default' => false,
                'cookies' => ['_fbp', 'utm_source'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toEmbedConfig(): array
    {
        return [
            'publicKey' => $this->public_key,
            'siteName' => $this->name,
            'domain' => $this->domain,
            'complianceMode' => $this->compliance_mode,
            'position' => $this->position,
            'theme' => $this->theme,
            'accentColor' => $this->accent_color,
            'heading' => $this->heading,
            'message' => $this->message,
            'acceptAllLabel' => $this->accept_all_label,
            'rejectAllLabel' => $this->reject_all_label,
            'customizeLabel' => $this->customize_label,
            'savePreferencesLabel' => $this->save_preferences_label,
            'privacyPolicyUrl' => $this->privacy_policy_url,
            'showRejectAll' => $this->show_reject_all,
            'showCloseButton' => $this->show_close_button,
            'respectDnt' => $this->respect_dnt,
            'respectGpc' => $this->respect_gpc,
            'autoBlockScripts' => $this->auto_block_scripts,
            'consentExpiryDays' => $this->consent_expiry_days,
            'consentVersion' => $this->consent_version,
            'categories' => $this->categories ?? [],
        ];
    }
}
