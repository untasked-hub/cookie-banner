<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('workspace CSV exports only the documented columns and escapes formula prefixes', function () {
    $user = User::factory()->create();
    $site = CookieSite::factory()->for($user)->create();
    foreach (['=', '+', '-', '@'] as $prefix) {
        ConsentEvent::factory()->for($site)->create([
            'accepted_categories' => ['necessary'],
            'visitor_hash' => str_repeat('a', 64),
            'page_path' => $prefix.'formula',
        ]);
    }

    $response = $this->withToken($user->issueApiToken())
        ->get('/api/v1/sites/'.$site->public_key.'/events?format=csv')
        ->assertOk()
        ->assertDownload('cookiebanner-'.$site->public_key.'-events.csv');

    $csv = $response->streamedContent();
    $lines = explode("\n", trim($csv));

    expect(array_shift($lines))->toBe('created_at,consent_version,action,accepted_categories,rejected_categories,compliance_mode,device_type,country_code,page_path,snapshot_created_at');
    expect($csv)->not->toContain('visitor_hash', str_repeat('a', 64));
    expect($lines)->toHaveCount(4);
    foreach ($lines as $index => $line) {
        $cells = str_getcsv($line, escape: '');
        expect($cells[3])->toBe('["necessary"]');
        expect($cells[9])->toBe($site->snapshots()->sole()->created_at->toISOString());
        expect($cells[8])->toBe("'".['@', '-', '+', '='][$index].'formula');
    }
});

test('workspace JSON applies site, days, action and consent version filters newest first', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $site = CookieSite::factory()->for($user)->create();
    $events = ConsentEvent::factory()->for($site)->state([
        'action' => 'withdraw',
        'consent_version' => 2,
        'accepted_categories' => ['necessary'],
    ]);
    $events->create(['created_at' => now()->subDays(2), 'page_path' => '/older']);
    $events->create(['created_at' => now()->subDay(), 'page_path' => '/newer']);
    $events->create(['created_at' => now()->subDays(8)]);
    $events->create(['action' => 'accept_all']);
    $events->create(['consent_version' => 1]);
    $events->for(CookieSite::factory()->for($user))->create();

    $response = $this->withToken($user->issueApiToken())
        ->getJson('/api/v1/sites/'.$site->public_key.'/events?days=7&action=withdraw&consent_version=2')
        ->assertOk()
        ->assertJsonPath('schema', 'cookiebanner/v1')
        ->assertJsonPath('metadata.filters', ['days' => 7, 'action' => 'withdraw', 'consent_version' => 2])
        ->assertJsonCount(2, 'events')
        ->assertJsonPath('events.0.page_path', '/newer')
        ->assertJsonPath('events.1.page_path', '/older')
        ->assertJsonPath('events.0.accepted_categories', ['necessary']);

    expect(array_keys($response->json('events.0')))->toBe([
        'created_at', 'consent_version', 'action', 'accepted_categories', 'rejected_categories',
        'compliance_mode', 'device_type', 'country_code', 'page_path', 'snapshot_created_at',
    ]);
});

test('export reports effective clamped and default filters', function (string $query, int $days) {
    $demo = CookieSite::factory()->demo()->create();

    $this->getJson('/sites/'.$demo->id.'/events/export'.$query)
        ->assertOk()
        ->assertJsonPath('metadata.filters', ['days' => $days, 'action' => null, 'consent_version' => null]);
})->with([
    ['', 90],
    ['?days=0', 1],
    ['?days=999&action=invalid&consent_version=1.5', 365],
    ['?days[]=7&action[]=withdraw&consent_version[]=2', 90],
]);

test('export caps results at 5000 even when events share a timestamp', function () {
    $this->freezeTime();
    $demo = CookieSite::factory()->demo()->create();
    $events = ConsentEvent::factory()->for($demo);
    $first = $events->create(['page_path' => '/first']);
    $row = $events->make(['created_at' => now(), 'updated_at' => now()])->getAttributes();
    foreach (range(1, 20) as $batch) {
        ConsentEvent::query()->insert(array_fill(0, 250, $row));
    }

    $this->getJson('/sites/'.$demo->id.'/events/export')
        ->assertOk()
        ->assertJsonCount(5000, 'events')
        ->assertJsonMissing(['page_path' => $first->page_path]);
});

test('workspace export requires a token and hides unknown and unowned sites', function () {
    $user = User::factory()->create();
    $site = CookieSite::factory()->for(User::factory())->create();
    $demo = CookieSite::factory()->demo()->create();

    $this->getJson('/api/v1/sites/'.$site->public_key.'/events')->assertUnauthorized();

    $this->withToken($user->issueApiToken());
    foreach ([$site->public_key, $demo->public_key, 'unknown'] as $key) {
        $this->getJson('/api/v1/sites/'.$key.'/events')->assertNotFound();
    }
});

test('browser export allows demo, session-owned and account-owned sites', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();
    $guest = CookieSite::factory()->create(['owner_token' => 'session-owner']);
    $demo = CookieSite::factory()->demo()->create();

    $this->get('/sites/'.$site->id.'/events/export')->assertForbidden();
    $this->get('/sites/'.$guest->id.'/events/export')->assertForbidden();
    $this->get('/sites/'.$demo->id.'/events/export')->assertOk();

    $this->withSession(['cb_owner_token' => 'session-owner'])
        ->get('/sites/'.$guest->id.'/events/export?format=csv')
        ->assertDownload('cookiebanner-'.$guest->public_key.'-events.csv');

    $this->actingAs(User::factory()->create())->get('/sites/'.$site->id.'/events/export')->assertForbidden();
    $this->actingAs($owner)->get('/sites/'.$site->id.'/events/export')
        ->assertDownload('cookiebanner-'.$site->public_key.'-events.json');
});
