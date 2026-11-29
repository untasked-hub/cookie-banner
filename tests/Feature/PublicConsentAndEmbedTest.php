<?php

use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Services\ConsentAnalyticsService;
use App\Services\EmbedScriptGenerator;
use App\Services\SiteOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the default tag stays stable while the advanced tag pins the current bytes', function () {
    $site = CookieSite::factory()->create();
    $origin = 'https://studio.example.test';
    $url = "$origin/embed/{$site->public_key}.js?v=2";
    $generator = app(EmbedScriptGenerator::class);
    $script = $generator->generate($site, "$origin/api/consent/{$site->public_key}");
    $hash = base64_encode(hash('sha384', $script, true));
    $install = app(SiteOnboardingService::class)->installDetails($site, $origin);

    expect($this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-cache, private')->getContent())->toBe($script)
        ->and($generator->sriHash($site, $origin.'/'))->toBe($hash)
        ->and($install['sri_hash'])->toBe($hash)
        ->and($install['script_tag'])->toBe('<script src="'.$url.'" defer></script>')
        ->and($install['pinned_script_tag'])->toBe('<script src="'.$url.'" integrity="sha384-'.$hash.'" crossorigin="anonymous" defer></script>');

    $site->applyBannerConfig(['heading' => 'New published copy']);

    $updated = app(SiteOnboardingService::class)->installDetails($site, $origin);
    expect($updated['script_tag'])->toBe($install['script_tag'])
        ->and($updated['sri_hash'])->not->toBe($hash);
    $this->get($url)->assertSee('New published copy');
});

test('the original embed URL preserves bytes for existing integrity tags', function () {
    $site = new CookieSite(['public_key' => 'cb_legacy_fixture', 'heading' => 'Legacy fixture']);
    $runtime = app(EmbedScriptGenerator::class)->generate(
        $site,
        'https://studio.example.test/api/consent/cb_legacy_fixture',
        legacy: true,
    );

    expect(hash('sha384', $runtime))->toBe(
        '133810e11432485c4c2d9ec0a337131a19d9371e5170963b097c3eb5feac82e3300338568446e8a2915758dcee4af8be'
    );
});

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
        ->toContain('data-cookie-category')
        ->toContain('role="dialog" aria-modal="true"')
        ->toContain('aria-labelledby="cb-heading" aria-describedby="cb-message"')
        ->toContain('aria-label="Cookie preferences"')
        ->toContain("shadow.getElementById('cb-dialog').focus()")
        ->toContain("if (event.key === 'Escape') {\n      event.preventDefault();\n      commitConsent('dismiss', requiredKeys());")
        ->toContain("document.addEventListener('keydown', handleBannerKeydown, true)")
        ->toContain("document.removeEventListener('keydown', handleBannerKeydown, true)")
        ->toContain("event.key !== 'Tab'")
        ->toContain('controls.indexOf(shadow.activeElement)')
        ->toContain('event.shiftKey')
        ->toContain('previousFocus = document.activeElement')
        ->toContain("target.isConnected && typeof target.focus === 'function') target.focus()")
        ->toContain('withdrawConsent: withdrawConsent')
        ->toContain("document.addEventListener('click'")
        ->toContain("closest('[data-cookiebanner-preferences]')")
        ->toContain("window.location.hash === '#cookie-preferences'");
});

test('public consent records withdrawal as its own action', function () {
    $site = CookieSite::factory()->create();

    expect(ConsentEvent::ACTIONS)->toContain('withdraw');

    $this->postJson('/api/consent/'.$site->public_key, [
        'action' => 'withdraw',
        'accepted_categories' => ['necessary'],
    ])->assertCreated()->assertJsonPath('accepted_categories', ['necessary']);

    $event = $site->consentEvents()->sole();
    expect($event->action)->toBe('withdraw')
        ->and($event->accepted_categories)->toBe(['necessary']);

    $analytics = app(ConsentAnalyticsService::class)->summarize($site);
    expect($analytics['actions']['withdraw'])->toBe(1)
        ->and(array_sum(array_column($analytics['daily'], 'withdraw')))->toBe(1);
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
