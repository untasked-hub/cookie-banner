<?php

namespace App\Rules;

use App\Services\SiteOnboardingService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts a bare host, a host with a path, or a full URL and rejects anything
 * that does not reduce to a usable domain — so a typo fails at signup instead
 * of producing a banner with an unusable embed target.
 */
class DomainHost implements ValidationRule
{
    public function __construct(private readonly SiteOnboardingService $onboarding) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Provide a domain such as "docs.example.com" or a full URL.');

            return;
        }

        $host = $this->onboarding->normalizeDomain($value);

        if (preg_match('~^[a-z][a-z0-9+.-]*://~i', trim($value))
            && ! preg_match('~^https?://~i', trim($value))) {
            $fail('Use an HTTP or HTTPS URL.');

            return;
        }

        if (! preg_match('/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D', $host)) {
            $fail('That does not look like a domain. Use a host such as "docs.example.com" or a full URL like "https://example.com".');
        }
    }
}
