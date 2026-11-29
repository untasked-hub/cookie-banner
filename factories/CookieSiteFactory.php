<?php

namespace Database\Factories;

use App\Models\CookieSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CookieSite>
 */
class CookieSiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'owner_token' => null,
            'public_key' => CookieSite::generatePublicKey(),
            'name' => $this->faker->company().' Web',
            'domain' => $this->faker->domainName(),
            'compliance_mode' => 'opt_in',
            'position' => 'bottom_right',
            'theme' => 'light',
            'accent_color' => '#059669',
            'heading' => 'We value your privacy',
            'message' => 'We use essential cookies to keep this site reliable and optional analytics cookies to understand traffic.',
            'accept_all_label' => 'Accept all',
            'reject_all_label' => 'Reject non-essential',
            'customize_label' => 'Customize',
            'save_preferences_label' => 'Save preferences',
            'privacy_policy_url' => 'https://example.com/privacy',
            'show_reject_all' => true,
            'show_close_button' => true,
            'respect_dnt' => true,
            'respect_gpc' => true,
            'auto_block_scripts' => true,
            'consent_expiry_days' => 180,
            'categories' => CookieSite::defaultCategories(),
            'is_demo' => false,
            'consent_version' => 1,
        ];
    }

    public function demo(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'owner_token' => null,
            'name' => 'Demo Site',
            'domain' => 'demo.cookiebanner.test',
            'is_demo' => true,
        ]);
    }
}
