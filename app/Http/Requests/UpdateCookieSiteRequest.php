<?php

namespace App\Http\Requests;

use App\Models\CookieSite;
use App\Rules\DomainHost;
use App\Services\SiteOnboardingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCookieSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::configRules();
    }

    /**
     * @return array<string, mixed>
     */
    public static function configRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'domain' => ['required', 'string', 'min:3', 'max:255', new DomainHost(app(SiteOnboardingService::class))],
            'compliance_mode' => ['required', 'string', Rule::in(CookieSite::COMPLIANCE_MODES)],
            'position' => ['required', 'string', Rule::in(CookieSite::POSITIONS)],
            'theme' => ['required', 'string', Rule::in(CookieSite::THEMES)],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'heading' => ['required', 'string', 'min:2', 'max:160'],
            'message' => ['required', 'string', 'min:5', 'max:1000'],
            'accept_all_label' => ['required', 'string', 'min:1', 'max:64'],
            'reject_all_label' => ['required', 'string', 'min:1', 'max:64'],
            'customize_label' => ['required', 'string', 'min:1', 'max:64'],
            'save_preferences_label' => ['required', 'string', 'min:1', 'max:64'],
            'privacy_policy_url' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'show_reject_all' => ['required', 'boolean'],
            'show_close_button' => ['required', 'boolean'],
            'respect_dnt' => ['required', 'boolean'],
            'respect_gpc' => ['required', 'boolean'],
            'auto_block_scripts' => ['required', 'boolean'],
            'consent_expiry_days' => ['required', 'integer', 'min:1', 'max:730'],
            'consent_log_retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'categories' => ['required', 'array', 'list', 'min:1', 'max:10'],
            'categories.*' => ['array:key,name,description,required,enabled_by_default,cookies'],
            'categories.*.key' => ['required', 'string', 'alpha_dash:ascii', 'distinct', 'max:32'],
            'categories.*.name' => ['required', 'string', 'min:1', 'max:64'],
            'categories.*.description' => ['required', 'string', 'min:1', 'max:280'],
            'categories.*.required' => ['required', 'boolean'],
            'categories.*.enabled_by_default' => ['required', 'boolean'],
            'categories.*.cookies' => ['present', 'array', 'list', 'max:20'],
            'categories.*.cookies.*' => ['string', 'max:64'],
        ];
    }

    /** @return list<string> */
    public static function configFields(): array
    {
        return array_values(array_filter(
            array_keys(self::configRules()),
            fn (string $field) => ! str_contains($field, '.'),
        ));
    }
}
