<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\ConsentAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('analytics totals and rates use the selected calendar window', function () {
    $this->freezeSecond();
    $site = CookieSite::factory()->create();
    $since = now()->subDays(13)->startOfDay();

    $events = ConsentEvent::factory()->for($site);
    $old = $events->create([
        'created_at' => now()->subDays(30),
        'action' => 'accept_all',
        'device_type' => 'tablet',
        'accepted_categories' => ['necessary', 'analytics'],
    ]);
    $events->create([
        'created_at' => $since,
        'action' => 'accept_all',
        'device_type' => 'desktop',
        'accepted_categories' => ['necessary', 'analytics'],
    ]);
    $events->create([
        'created_at' => now()->subDay(),
        'action' => 'reject_all',
        'device_type' => 'mobile',
        'accepted_categories' => ['necessary'],
    ]);
    $events->create([
        'created_at' => now(),
        'action' => 'custom',
        'device_type' => 'mobile',
        'accepted_categories' => ['necessary', 'analytics'],
    ]);

    $summary = app(ConsentAnalyticsService::class)->summarize($site, 14);
    $category = collect($summary['categories'])->firstWhere('key', 'analytics');

    expect($summary['total_events'])->toBe(3)
        ->and($summary['accept_rate'])->toBe(33.3)
        ->and($summary['reject_rate'])->toBe(33.3)
        ->and($summary['custom_rate'])->toBe(33.3)
        ->and($summary['actions'])->toMatchArray(['accept_all' => 1, 'reject_all' => 1, 'custom' => 1])
        ->and($summary['devices'])->toBe(['desktop' => 1, 'mobile' => 2, 'tablet' => 0])
        ->and($category)->toMatchArray(['accepted' => 2, 'rate' => 66.7])
        ->and($summary['daily'])->toHaveCount(14)
        ->and($summary['daily'][0]['accept_all'])->toBe(1)
        ->and(array_sum(array_column($summary['daily'], 'total')))->toBe(3)
        ->and(array_column($summary['recent'], 'id'))->toContain($old->id);
});
