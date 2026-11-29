<?php

use App\Models\CookieSite;
use App\Models\User;
use App\Services\EmbedScriptGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('an embed ping records the last execution without creating a consent event', function () {
    $this->freezeSecond();
    $site = CookieSite::factory()->create(['install_ping_at' => now()->subDay()]);
    $url = "/api/consent/{$site->public_key}/ping";

    $this->options($url)->assertNoContent()->assertHeader('Access-Control-Allow-Origin', '*');
    $this->postJson($url, ['path' => '/pricing'])
        ->assertCreated()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertHeaderMissing('Set-Cookie');

    expect($site->refresh()->install_ping_at->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($site->installVerification()['install_status'])->toBe('verified')
        ->and($site->consentEvents()->exists())->toBeFalse();

    $this->postJson('/api/consent/unknown/ping')->assertNotFound();
});

test('the embed script sends a ping to the site endpoint', function () {
    $site = CookieSite::factory()->create();

    $this->get("/embed/{$site->public_key}.js")
        ->assertOk()
        ->assertSee('var PING_ENDPOINT = ', false)
        ->assertSee("/api/consent/{$site->public_key}/ping", false)
        ->assertSee('fetch(PING_ENDPOINT', false);
});

test('owners can run a check from Studio', function (string $scenario, string $outcome, ?int $httpStatus, ?string $detail = null) {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create(['domain' => 'example.com']);
    $origin = 'https://studio.example.test';
    $embedUrl = "$origin/embed/{$site->public_key}.js?v=2";
    $generator = app(EmbedScriptGenerator::class);
    $snippet = match ($scenario) {
        'wrong_integrity' => '<script integrity="sha384-incorrect" src="'.$embedUrl.'"></script>',
        'missing_integrity' => str_replace($embedUrl, '/other.js', $generator->scriptTag($site, $origin))
            .'<script src="'.$embedUrl.'"></script>',
        'pinned' => $generator->scriptTag($site, $origin, pinned: true),
        'wrong_version', 'wrong_key' => '<script src="'.$embedUrl.'"></script>',
        default => $generator->scriptTag($site, $origin),
    };
    $embedBody = '(function(){var CONFIG = '.json_encode([
        'publicKey' => $scenario === 'wrong_key' ? 'another-site' : $site->public_key,
        'consentVersion' => $scenario === 'wrong_version' ? 999 : $site->consent_version,
    ]).';})();';

    $responses = [
        'https://example.com' => match ($scenario) {
            'snippet_missing' => Http::response(str_repeat(' ', 512 * 1024).$snippet),
            'unreachable' => Http::failedConnection(),
            'error' => Http::response($snippet, 503),
            'relative_url' => Http::response('<script src="/embed/'.$site->public_key.'.js"></script>'),
            'user_info' => Http::response(str_replace('https://', 'https://user@', $snippet)),
            default => Http::response($snippet),
        },
    ];
    $embedResponse = match ($scenario) {
        'snippet_found', 'pinned', 'wrong_integrity', 'missing_integrity' => Http::response(
            $this->get($embedUrl)->assertOk()->getContent()
        ),
        'wrong_version', 'wrong_key' => Http::response($embedBody),
        'invalid_config' => Http::response('var CONFIG = {invalid};'),
        'embed_unreachable' => Http::failedConnection(),
        'embed_http_error' => Http::response('', 404),
        default => null,
    };
    if ($embedResponse !== null) {
        $responses[$embedUrl] = $embedResponse;
    }
    Http::preventStrayRequests()->fake($responses);

    $this->actingAs($owner)->post("/sites/{$site->id}/verify")
        ->assertRedirect(route('home', ['site' => $site->public_key]))
        ->assertSessionHas('flash');

    expect($site->refresh()->install_check_status)->toBe($outcome)
        ->and($site->install_check_http_status)->toBe($httpStatus)
        ->and($site->install_check_at)->not->toBeNull()
        ->and($site->installVerification()['install_status'])->toBe($outcome === 'snippet_found' ? 'verified' : 'check_failed');

    if ($detail !== null) {
        expect($site->install_check_detail)->toBe($detail);
    }

    Http::assertSent(fn ($request) => $request->url() === 'https://example.com'
        && $request->hasHeader('User-Agent', 'CookieBanner-InstallCheck/1.0'));
})->with([
    ['snippet_found', 'snippet_found', 200],
    ['pinned', 'snippet_found', 200],
    ['wrong_integrity', 'stale_snippet', 200, 'Your pinned snippet has an outdated integrity hash. Replace the tag with the current pinned tag from Studio.'],
    ['missing_integrity', 'snippet_found', 200],
    ['snippet_missing', 'snippet_missing', 200],
    ['unreachable', 'unreachable', null],
    ['error', 'error', 503],
    ['relative_url', 'error', 200, 'Could not parse the embed script URL.'],
    ['user_info', 'error', 200, 'Could not parse the embed script URL.'],
    ['wrong_version', 'config_mismatch', 200, 'The embed script loaded but does not match the published configuration.'],
    ['wrong_key', 'config_mismatch', 200],
    ['invalid_config', 'config_mismatch', 200],
    ['embed_unreachable', 'embed_unreachable', 200],
    ['embed_http_error', 'embed_unreachable', 404, 'Embed responded with HTTP 404'],
]);

test('Studio forbids verification for a demo or another owner’s site', function () {
    Http::fake();

    $owner = User::factory()->create();
    $sites = [CookieSite::factory()->create(), CookieSite::factory()->demo()->create()];

    foreach ($sites as $site) {
        $this->actingAs($owner)->post("/sites/{$site->id}/verify")->assertForbidden();
    }

    Http::assertNothingSent();
});

test('a bearer token can run and read verification for its own site', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create(['domain' => 'example.com', 'heading' => 'Privacy }; settings']);
    $url = "/api/v1/sites/{$site->public_key}";
    $this->withToken($owner->issueApiToken());

    $embedPath = "/embed/{$site->public_key}.js?v=2";
    $origin = 'https://studio.example.test';
    $embedUrl = $origin.$embedPath;
    Http::preventStrayRequests()->fake([
        'https://example.com' => Http::response(app(EmbedScriptGenerator::class)->scriptTag($site, $origin)),
        $embedUrl => Http::response($this->get($embedUrl)->assertOk()->getContent()),
    ]);

    $this->getJson($url)->assertOk()->assertJsonPath('site.install_status', 'pending');
    $this->postJson($url.'/verify')->assertOk()
        ->assertJsonStructure(['verification' => [
            'install_ping_at', 'install_check_at', 'install_check_status',
            'install_check_http_status', 'install_check_detail', 'install_status',
        ]])
        ->assertJsonPath('ok', true)
        ->assertJsonPath('site.install_status', 'verified')
        ->assertJsonPath('verification.install_check_status', 'snippet_found');

    $this->getJson($url.'/verification')->assertOk()
        ->assertJsonPath('verification.install_status', 'verified')
        ->assertJsonPath('verification.install_check_http_status', 200);

    $this->postJson('/api/v1/sites/unknown/verify')->assertNotFound();
    $this->getJson('/api/v1/sites/unknown/verification')->assertNotFound();
    Http::assertSentCount(2);
});
