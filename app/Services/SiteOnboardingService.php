<?php

namespace App\Services;

use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Turns the smallest possible amount of information (a domain) into a ready-to-
 * install consent banner, so an agent can go from signup to embed tag in one call.
 */
class SiteOnboardingService
{
    public function __construct(private readonly EmbedScriptGenerator $scriptGenerator) {}

    /**
     * Accepts "https://docs.acme.io/pricing?x=1" or "docs.acme.io/" and
     * returns the bare host used for display and validation.
     */
    public function normalizeDomain(string $input): string
    {
        $domain = trim($input);
        $domain = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $domain) ?? $domain;
        $domain = preg_split('~[/?#]~', $domain)[0] ?? $domain;
        $domain = preg_replace('/:\d+$/', '', $domain) ?? $domain;

        return Str::lower(trim($domain, ". \t\n\r\0\x0B"));
    }

    /**
     * Human-friendly default name derived from a host: "docs.acme.io" => "Acme Docs".
     */
    public function suggestName(string $domain): string
    {
        $labels = array_values(array_filter(explode('.', $domain), fn (string $label) => $label !== ''));

        if ($labels === []) {
            return 'My Website';
        }

        // Drop the public suffix (io, com, co.uk ...) then the registrable label.
        if (count($labels) >= 3 && in_array(end($labels), ['uk', 'au', 'nz', 'za', 'br', 'jp'], true)) {
            array_pop($labels);
            array_pop($labels) ?: null;
            $labels = array_values($labels);
        } elseif (count($labels) > 1) {
            array_pop($labels);
        }

        if ($labels === []) {
            return 'My Website';
        }

        $subdomain = $labels[0];
        $base = $labels[count($labels) > 1 ? count($labels) - 1 : 0];
        $word = count($labels) > 1 && ! in_array($subdomain, ['www'], true) ? $subdomain : $base;
        $word = str_replace(['-', '_'], ' ', (string) $word);

        return Str::title(trim($word)) ?: 'My Website';
    }

    /**
     * Default banner copy that already reads correctly for the new site.
     */
    public function defaultMessage(string $siteName, string $domain): string
    {
        return "We use strictly necessary cookies to run {$siteName} ({$domain}) and optional cookies to measure "
            .'how the site is used. You can change your choice at any time.';
    }

    /**
     * @param  array{name?: string|null, domain: string, compliance_mode?: string|null}  $input
     */
    public function createSite(?User $user, array $input, ?string $ownerToken = null): CookieSite
    {
        $domain = $this->normalizeDomain($input['domain']);
        $name = trim((string) ($input['name'] ?? '')) ?: $this->suggestName($domain);

        return CookieSite::query()->create([
            'user_id' => $user?->id,
            'owner_token' => $ownerToken,
            'public_key' => CookieSite::generatePublicKey(),
            'name' => $name,
            'domain' => $domain,
            'compliance_mode' => $input['compliance_mode'] ?? 'opt_in',
            'position' => 'bottom_right',
            'theme' => 'light',
            'accent_color' => '#059669',
            'heading' => 'We value your privacy',
            'message' => $this->defaultMessage($name, $domain),
            'accept_all_label' => 'Accept all',
            'reject_all_label' => 'Reject optional',
            'customize_label' => 'Customize preferences',
            'save_preferences_label' => 'Save preferences',
            'privacy_policy_url' => strlen($domain) <= 239 ? 'https://'.$domain.'/privacy' : null,
            'show_reject_all' => true,
            'show_close_button' => true,
            'respect_dnt' => true,
            'respect_gpc' => true,
            'auto_block_scripts' => true,
            'consent_expiry_days' => 180,
            'categories' => CookieSite::defaultCategories(),
            'is_demo' => false,
            'consent_version' => 1,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function installDetails(CookieSite $site, string $origin): array
    {
        return [
            'script_url' => $this->scriptGenerator->scriptUrl($site, $origin),
            'script_tag' => $this->scriptGenerator->scriptTag($site, $origin),
            'pinned_script_tag' => $this->scriptGenerator->scriptTag($site, $origin, pinned: true),
            'sri_hash' => $this->scriptGenerator->sriHash($site, $origin),
            'upgrade_note' => 'After each banner publish or embed runtime change, replace the entire pinned tag on every page where it is installed. Its integrity hash must match the current script or the browser will block it.',
            'preferences_snippet' => '<a href="#cookie-preferences" data-cookiebanner-preferences>Cookie preferences</a>',
            'preferences_note' => "Opens the banner's preferences panel so visitors can change or withdraw consent.",
            'consent_endpoint' => $origin.'/api/consent/'.$site->public_key,
            'studio_url' => $origin.'/?site='.$site->public_key,
        ];
    }

    /**
     * Short, copy-pasteable checklist returned by the API and shown in the UI.
     *
     * @return list<string>
     */
    public function nextSteps(CookieSite $site, string $origin): array
    {
        return [
            'Paste this tag in the <head> of '.$site->domain.': '.$this->scriptGenerator->scriptTag($site, $origin),
            'Reload the page — the consent banner appears for visitors with no saved choice.',
            'Optional: mark third-party scripts with type="text/plain" data-cookie-category="analytics" so they stay blocked until consent.',
            'Publish changes in Studio and the default tag loads them automatically: '.$origin.'/?site='.$site->public_key,
        ];
    }
}
