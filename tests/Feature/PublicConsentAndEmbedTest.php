<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\ConsentAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public embed script serves executable javascript with site config and headers', function () {
    $site = CookieSite::factory()->demo()->create([
        'name' => 'Storefront',
        'heading' => 'Privacy Choices',
    ]);

    $response = $this->get('/embed/'.$site->public_key.'.js');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Set-Cookie')
        ->assertHeader('Access-Control-Allow-Origin', '*');

    $body = $response->getContent();
    expect($body)
        ->toContain('cb_consent_')
        ->toContain($site->public_key)
        ->toContain('Privacy Choices')
        ->toContain('globalPrivacyControl')
        ->toContain('data-cookie-category');
});

test('public consent endpoint records events and updates analytics summary', function () {
    $site = CookieSite::factory()->create();

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'accept_all',
        'accepted_categories' => ['necessary', 'analytics', 'marketing'],
        'page_path' => '/pricing',
        'device_type' => 'desktop',
        'country_code' => 'DE',
        'gpc_signal' => false,
    ])->assertCreated()->assertJson(['ok' => true]);

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'reject_all',
        'accepted_categories' => ['necessary'],
        'page_path' => '/docs',
        'device_type' => 'mobile',
        'country_code' => 'FR',
        'gpc_signal' => true,
    ])->assertCreated();

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'custom',
        'accepted_categories' => ['necessary', 'analytics'],
        'page_path' => '/blog',
        'device_type' => 'tablet',
        'country_code' => 'US',
    ])->assertCreated();

    expect(ConsentEvent::where('cookie_site_id', $site->id)->count())->toBe(3);

    $analytics = app(ConsentAnalyticsService::class)->summarize($site, 14);
    expect($analytics['total_events'])->toBe(3);
    expect($analytics['actions']['accept_all'])->toBe(1);
    expect($analytics['actions']['reject_all'])->toBe(1);
    expect($analytics['actions']['custom'])->toBe(1);
    expect($analytics['devices']['desktop'])->toBe(1);
    expect($analytics['devices']['mobile'])->toBe(1);
    expect($analytics['devices']['tablet'])->toBe(1);
    expect($analytics['recent'])->toHaveCount(3);

    $this->options('/api/consent/'.$site->public_key)
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', '*');
});

test('public consent endpoint validates payload and returns 404 for unknown key', function () {
    $site = CookieSite::factory()->create();

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'invalid_action',
        'accepted_categories' => 'not-an-array',
    ])->assertUnprocessable();

    $this->postJson('/api/consent/cb_nonexistent_key', [
        'action' => 'accept_all',
        'accepted_categories' => ['necessary'],
    ])->assertNotFound();

    $this->get('/embed/cb_nonexistent_key.js')->assertNotFound();
});

test('public consent stores a consistent configured category set and keeps analytics private', function () {
    $site = CookieSite::factory()->create();

    $this->postJson('/api/consent/'.$site->public_key.'?with_analytics=1', [
        'action' => 'custom',
        'accepted_categories' => ['analytics', 'unknown', 'analytics'],
        'rejected_categories' => ['necessary', 'analytics'],
    ], ['Origin' => 'https://example.com'])
        ->assertCreated()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertJsonPath('accepted_categories', ['necessary', 'analytics'])
        ->assertJsonMissingPath('analytics');

    $event = $site->consentEvents()->sole();
    expect($event->rejected_categories)->toBe(['preferences', 'marketing']);
});

test('a site with no required categories accepts an empty consent choice', function () {
    $categories = CookieSite::defaultCategories();
    $categories[0]['required'] = false;
    $site = CookieSite::factory()->create(['categories' => $categories]);

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'reject_all',
        'accepted_categories' => [],
    ])->assertCreated()->assertJsonPath('accepted_categories', []);
});
