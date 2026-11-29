<?php

namespace App\Services;

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use Illuminate\Support\Carbon;

class CookieBannerDemoSeeder
{
    public function ensureDemoSite(): CookieSite
    {
        $demo = CookieSite::query()->where('is_demo', true)->first();

        if ($demo !== null) {
            return $demo;
        }

        $demo = CookieSite::query()->firstOrCreate(['public_key' => 'cb_opencore_demo'], [
            'user_id' => null,
            'owner_token' => null,
            'name' => 'OpenCore Docs & SaaS Demo',
            'domain' => 'demo.cookiebanner.dev',
            'compliance_mode' => 'opt_in',
            'position' => 'bottom_right',
            'theme' => 'light',
            'accent_color' => '#059669',
            'heading' => 'Your privacy choices matter',
            'message' => 'We use strictly necessary cookies to operate this service and optional analytics cookies to understand aggregate usage. No personal data is sold.',
            'accept_all_label' => 'Accept all',
            'reject_all_label' => 'Reject optional',
            'customize_label' => 'Customize preferences',
            'save_preferences_label' => 'Save preferences',
            'privacy_policy_url' => 'https://example.com/privacy',
            'show_reject_all' => true,
            'show_close_button' => true,
            'respect_dnt' => true,
            'respect_gpc' => true,
            'auto_block_scripts' => true,
            'consent_expiry_days' => 180,
            'categories' => CookieSite::defaultCategories(),
            'is_demo' => true,
            'consent_version' => 1,
        ]);

        if (! $demo->wasRecentlyCreated) {
            return $demo;
        }

        $now = Carbon::now();
        $samples = [
            ['daysAgo' => 6, 'action' => 'accept_all', 'accepted' => ['necessary', 'analytics', 'preferences', 'marketing'], 'device' => 'desktop', 'country' => 'US', 'path' => '/'],
            ['daysAgo' => 6, 'action' => 'reject_all', 'accepted' => ['necessary'], 'device' => 'mobile', 'country' => 'DE', 'path' => '/pricing'],
            ['daysAgo' => 5, 'action' => 'custom', 'accepted' => ['necessary', 'analytics'], 'device' => 'desktop', 'country' => 'GB', 'path' => '/docs'],
            ['daysAgo' => 4, 'action' => 'accept_all', 'accepted' => ['necessary', 'analytics', 'preferences', 'marketing'], 'device' => 'desktop', 'country' => 'CA', 'path' => '/'],
            ['daysAgo' => 3, 'action' => 'gpc_auto', 'accepted' => ['necessary'], 'device' => 'desktop', 'country' => 'US', 'path' => '/blog'],
            ['daysAgo' => 2, 'action' => 'accept_all', 'accepted' => ['necessary', 'analytics', 'preferences', 'marketing'], 'device' => 'mobile', 'country' => 'FR', 'path' => '/'],
            ['daysAgo' => 2, 'action' => 'custom', 'accepted' => ['necessary', 'analytics', 'preferences'], 'device' => 'tablet', 'country' => 'NL', 'path' => '/docs'],
            ['daysAgo' => 1, 'action' => 'reject_all', 'accepted' => ['necessary'], 'device' => 'mobile', 'country' => 'DE', 'path' => '/'],
            ['daysAgo' => 1, 'action' => 'accept_all', 'accepted' => ['necessary', 'analytics', 'preferences', 'marketing'], 'device' => 'desktop', 'country' => 'US', 'path' => '/pricing'],
            ['daysAgo' => 0, 'action' => 'accept_all', 'accepted' => ['necessary', 'analytics', 'preferences', 'marketing'], 'device' => 'desktop', 'country' => 'GB', 'path' => '/'],
            ['daysAgo' => 0, 'action' => 'custom', 'accepted' => ['necessary', 'analytics'], 'device' => 'mobile', 'country' => 'SE', 'path' => '/self-host'],
        ];

        $allKeys = ['necessary', 'analytics', 'preferences', 'marketing'];

        foreach ($samples as $index => $sample) {
            $event = new ConsentEvent([
                'cookie_site_id' => $demo->id,
                'action' => $sample['action'],
                'accepted_categories' => $sample['accepted'],
                'rejected_categories' => array_values(array_diff($allKeys, $sample['accepted'])),
                'compliance_mode' => $demo->compliance_mode,
                'device_type' => $sample['device'],
                'country_code' => $sample['country'],
                'page_path' => $sample['path'],
                'visitor_hash' => hash('sha256', 'demo-seed-'.$index),
                'consent_version' => 1,
            ]);
            $timestamp = $now->copy()->subDays($sample['daysAgo'])->subHours($index % 8);
            $event->created_at = $timestamp;
            $event->updated_at = $timestamp;
            $event->save();
        }

        return $demo;
    }
}
