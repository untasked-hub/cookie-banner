<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\ConsentLogRetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
});

test('a ninety-day purge deletes expired events and summarizes the surviving history', function () {
    $site = CookieSite::factory()->create(['consent_log_retention_days' => 90]);
    $oldestSurvivor = now()->subDays(90);
    $expired = ConsentEvent::factory()->for($site)->count(2)->create([
        'created_at' => now()->subDays(120),
    ]);
    $boundary = ConsentEvent::factory()->for($site)->create(['created_at' => $oldestSurvivor]);
    $recent = ConsentEvent::factory()->for($site)->create(['created_at' => now()->subDays(10)]);

    $retention = app(ConsentLogRetentionService::class);

    expect($retention->purge($site))->toBe(2)
        ->and(ConsentEvent::whereKey($expired->modelKeys())->exists())->toBeFalse()
        ->and($site->consentEvents()->orderBy('id')->pluck('id')->all())->toBe([$boundary->id, $recent->id])
        ->and($retention->historySummary($site))->toBe([
            'total_events' => 2,
            'oldest_event_at' => $oldestSurvivor->toIso8601String(),
            'events_older_than_window' => 0,
            'retention_days' => 90,
        ]);
});

test('an unset retention window preserves and summarizes all consent history', function () {
    $site = CookieSite::factory()->create(['consent_log_retention_days' => null]);
    $oldestEvent = now()->subDays(400);
    $events = ConsentEvent::factory()->for($site)->count(2)->create(['created_at' => $oldestEvent]);

    $retention = app(ConsentLogRetentionService::class);

    expect($retention->purge($site))->toBe(0)
        ->and($site->consentEvents()->orderBy('id')->pluck('id')->all())->toBe($events->modelKeys())
        ->and($retention->historySummary($site))->toBe([
            'total_events' => 2,
            'oldest_event_at' => $oldestEvent->toIso8601String(),
            'events_older_than_window' => 0,
            'retention_days' => null,
        ]);
});

test('the consent-events:purge command deletes expired events end to end and reports counts', function () {
    $retention = CookieSite::factory()->create(['consent_log_retention_days' => 90]);
    $unbounded = CookieSite::factory()->create(['consent_log_retention_days' => null]);
    $expired = ConsentEvent::factory()->for($retention)->count(3)->create(['created_at' => now()->subDays(120)]);
    $survivor = ConsentEvent::factory()->for($retention)->create(['created_at' => now()->subDays(10)]);
    $oldButUnbounded = ConsentEvent::factory()->for($unbounded)->create(['created_at' => now()->subDays(400)]);

    $exit = Artisan::call('consent-events:purge');
    $output = Artisan::output();

    expect($exit)->toBe(0)
        ->and(ConsentEvent::whereKey($expired->modelKeys())->exists())->toBeFalse()
        ->and(ConsentEvent::whereKey($survivor->id)->exists())->toBeTrue()
        ->and(ConsentEvent::whereKey($oldButUnbounded->id)->exists())->toBeTrue()
        ->and($output)->toContain("deleted 3 consent events");
});
