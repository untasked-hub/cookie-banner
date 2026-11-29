<?php

use App\Models\CookieSite;
use App\Models\User;
use App\Services\SelfHostDoctor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.url' => 'https://studio.example.test', 'filesystems.disks.public.root' => storage_path('framework')]);
    Http::preventStrayRequests();
});

test('the doctor command reports a passing installation', function () {
    $this->artisan('cookiebanner:doctor')
        ->expectsOutputToContain('Overall: PASS')
        ->assertSuccessful();

    Http::assertNothingSent();
});

test('the doctor command emits a JSON report and fails on invalid configuration', function () {
    expect(Artisan::call('cookiebanner:doctor', ['--json' => true]))->toBe(0);
    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($report)->toHaveKeys(['ok', 'checks'])
        ->and($report['ok'])->toBeTrue()
        ->and($report['checks'])->toHaveCount(6);
    foreach ($report['checks'] as $check) {
        expect($check)->toHaveKeys(['key', 'label', 'status', 'detail']);
    }

    config(['app.key' => 'base64:...']);
    expect(Artisan::call('cookiebanner:doctor', ['--json' => true]))->toBe(1)
        ->and(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['ok'])->toBeFalse();
});

test('the service checks configuration and can skip the embed probe', function () {
    CookieSite::factory()->create(['domain' => 'studio.example.test']);

    $checks = app(SelfHostDoctor::class)->checks(runEmbedCheck: false);

    expect(array_column($checks, 'status', 'key'))->toBe([
        'app_key' => 'pass',
        'database' => 'pass',
        'migrations' => 'pass',
        'storage' => 'pass',
        'app_url' => 'pass',
        'embed_script' => 'warn',
    ])->and($checks[1]['detail'])->toContain('sqlite');

    Http::assertNothingSent();
});

test('the doctor reports pending migrations and invalid URL and storage settings', function () {
    DB::table('migrations')->delete();
    config(['app.url' => 'ftp://studio.example.test', 'filesystems.disks.public.root' => null]);

    $report = app(SelfHostDoctor::class)->report();

    expect($report['ok'])->toBeFalse()
        ->and(array_column($report['checks'], 'status', 'key'))->toMatchArray([
            'migrations' => 'fail',
            'storage' => 'fail',
            'app_url' => 'fail',
            'embed_script' => 'fail',
        ]);
    Http::assertNothingSent();
});

test('the Studio report requires login and checks the primary embed over HTTP', function (int $httpStatus, string $checkStatus) {
    CookieSite::factory()->demo()->create();
    $site = CookieSite::factory()->create(['domain' => 'example.test']);
    CookieSite::factory()->create();
    $url = 'https://studio.example.test/embed/'.$site->public_key.'.js';
    Http::fake([$url => $httpStatus === 0 ? Http::failedConnection() : Http::response('', $httpStatus)]);

    $this->getJson(route('doctor.report'))->assertUnauthorized();
    Http::assertNothingSent();

    $response = $this->actingAs(User::factory()->create())
        ->getJson(route('doctor.report'))->assertOk()->assertJsonPath('ok', $checkStatus !== 'fail');
    $checks = array_column($response->json('checks'), null, 'key');

    expect($checks['app_url']['status'])->toBe('warn')
        ->and($checks['embed_script']['status'])->toBe($checkStatus)
        ->and($checks['embed_script']['detail'])->toContain($httpStatus === 0 ? 'Could not reach' : "HTTP {$httpStatus}");
    Http::assertSent(fn ($request) => $request->url() === $url && $request->method() === 'HEAD');
})->with([
    [200, 'pass'],
    [404, 'warn'],
    [0, 'fail'],
]);
