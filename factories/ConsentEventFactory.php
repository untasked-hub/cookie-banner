<?php

namespace Database\Factories;

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsentEvent>
 */
class ConsentEventFactory extends Factory
{
    public function definition(): array
    {
        $action = $this->faker->randomElement(['accept_all', 'reject_all', 'custom', 'dismiss']);
        $accepted = match ($action) {
            'accept_all' => ['necessary', 'analytics', 'preferences', 'marketing'],
            'custom' => ['necessary', 'analytics'],
            default => ['necessary'],
        };
        $all = ['necessary', 'analytics', 'preferences', 'marketing'];
        $rejected = array_values(array_diff($all, $accepted));

        return [
            'cookie_site_id' => CookieSite::factory(),
            'action' => $action,
            'accepted_categories' => $accepted,
            'rejected_categories' => $rejected,
            'compliance_mode' => 'opt_in',
            'device_type' => $this->faker->randomElement(['desktop', 'mobile', 'tablet']),
            'country_code' => $this->faker->randomElement(['US', 'DE', 'GB', 'FR', 'CA']),
            'page_path' => $this->faker->randomElement(['/', '/pricing', '/docs', '/blog']),
            'visitor_hash' => hash('sha256', $this->faker->uuid()),
            'consent_version' => 1,
        ];
    }
}
