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
        'categories',
        'is_demo',
        'consent_version',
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
            'categories' => 'array',
            'is_demo' => 'boolean',
            'consent_version' => 'integer',
        ];
    }

    public function applyBannerConfig(array $config): void
    {
        $this->increment('consent_version', 1, $config);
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
