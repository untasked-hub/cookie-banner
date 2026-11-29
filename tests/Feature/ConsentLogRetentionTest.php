<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Models\User;
use App\Services\ConsentLogRetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('retention history reports an empty site', function () {
    $site = CookieSite::factory()->create();

    expect(app(ConsentLogRetentionService::class)->historySummary($site))->toBe([
        'total_events' => 0,
        'oldest_event_at' => null,
        'events_older_than_window' => 0,
        'retention_days' => null,
    ]);
});

test('retention history counts stored events and those past the cutoff', function () {
    $this->freezeSecond();
    $site = CookieSite::factory()->create(['consent_log_retention_days' => 30]);
    $oldest = now()->subDays(31);

    foreach ([$oldest, now()->subDays(30), now()->subDay()] as $createdAt) {
        ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => $createdAt]);
    }

    expect(app(ConsentLogRetentionService::class)->historySummary($site))->toBe([
        'total_events' => 3,
        'oldest_event_at' => $oldest->toIso8601String(),
        'events_older_than_window' => 1,
        'retention_days' => 30,
    ]);
});

test('purge deletes expired events across batches and keeps snapshots and in-window events', function () {
    $this->freezeSecond();
    $site = CookieSite::factory()->create(['consent_log_retention_days' => 30]);
    $oldEvents = ConsentEvent::factory()->count(3)->create([
        'cookie_site_id' => $site->id,
        'created_at' => now()->subDays(31),
    ]);

    $snapshotIds = $site->snapshots()->pluck('id')->all();
    $recent = ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => now()->subDay()]);
    $boundary = ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => now()->subDays(30)]);
    $other = ConsentEvent::factory()->create(['created_at' => now()->subDays(31)]);

    expect(app(ConsentLogRetentionService::class)->purge($site, batchSize: 2))->toBe(3)
        ->and(ConsentEvent::whereKey($oldEvents->modelKeys())->exists())->toBeFalse()
        ->and($recent->fresh())->not->toBeNull()
        ->and($boundary->fresh())->not->toBeNull()
        ->and($other->fresh())->not->toBeNull()
        ->and($snapshotIds)->not->toBeEmpty()
        ->and($site->snapshots()->pluck('id')->all())->toBe($snapshotIds);
});

test('purge keeps all history when retention is unset', function () {
    $site = CookieSite::factory()->create();
    $event = ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => now()->subYear()]);

    expect(app(ConsentLogRetentionService::class)->purge($site))->toBe(0)
        ->and($event->fresh())->not->toBeNull();
});

test('the purge command supports one site and all sites with retention', function () {
    $first = CookieSite::factory()->create(['consent_log_retention_days' => 7]);
    $second = CookieSite::factory()->create(['consent_log_retention_days' => 7]);
    $unlimited = ConsentEvent::factory()->create(['created_at' => now()->subDays(8)]);

    foreach ([$first, $second] as $site) {
        ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => now()->subDays(8)]);
    }

    $this->artisan('consent-events:purge', ['--site' => $first->id])
        ->expectsOutput("Site {$first->id}: deleted 1 consent events.")
        ->assertSuccessful();
    expect($second->consentEvents()->count())->toBe(1);

    $this->artisan('consent-events:purge')
        ->expectsOutput("Site {$first->id}: deleted 0 consent events.")
        ->expectsOutput("Site {$second->id}: deleted 1 consent events.")
        ->assertSuccessful();
    expect($second->consentEvents()->count())->toBe(0)
        ->and($unlimited->fresh())->not->toBeNull();
});

test('owners can set and clear retention and see the history in Studio', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();

    foreach ([1, 3650, null] as $days) {
        $this->actingAs($owner)->put('/sites/'.$site->id, [...$site->toArray(), 'consent_log_retention_days' => $days])
            ->assertRedirect('/?site='.$site->public_key);
        expect($site->refresh()->consent_log_retention_days)->toBe($days);

        $this->get('/?site='.$site->public_key)
            ->assertInertia(fn ($page) => $page
                ->component('Studio', false)
                ->where('activeSite.consent_log_retention_days', $days)
                ->where('retention.retention_days', $days)
                ->where('retention.total_events', 0)
            );
    }
});

test('the update request rejects invalid retention values', function ($days) {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create(['consent_log_retention_days' => 30]);

    $this->actingAs($owner)->putJson('/sites/'.$site->id, [...$site->toArray(), 'consent_log_retention_days' => $days])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('consent_log_retention_days');

    expect($site->refresh()->consent_log_retention_days)->toBe(30);
})->with([0, 3651, 1.5, 'forever']);

test('the purge command rejects an empty site option without deleting events', function () {
    $site = CookieSite::factory()->create(['consent_log_retention_days' => 7]);
    $event = ConsentEvent::factory()->create(['cookie_site_id' => $site->id, 'created_at' => now()->subDays(8)]);

    $this->artisan('consent-events:purge', ['--site' => null])
        ->expectsOutput('Provide a valid cookie site ID.')
        ->assertFailed();

    expect($event->fresh())->not->toBeNull();
});
