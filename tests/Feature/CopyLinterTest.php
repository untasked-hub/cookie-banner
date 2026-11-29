<?php

use App\Models\CookieSite;
use App\Models\User;
use App\Services\ConsentCopyLinter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the copy linter returns all checks for the demo site', function () {
    $site = CookieSite::factory()->demo()->create();
    $response = $this->actingAs(User::factory()->create())->postJson(route('sites.copy-linter', $site));

    $response->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('ok', true)
        ->assertJsonStructure(['checks' => ['*' => ['key', 'label', 'status', 'detail', 'fix']]]);

    expect(array_column($response->json('checks'), 'key'))->toBe([
        'heading', 'message', 'accept_all_label', 'reject_all_label', 'customize_label',
        'save_preferences_label', 'privacy_policy_url', 'jargon', 'dark_pattern', 'readability',
    ]);
    expect(array_unique(array_column($response->json('checks'), 'status')))->toBe(['pass']);
    expect(array_unique(array_column($response->json('checks'), 'fix')))->toBe([null]);
});

test('the copy linter only lets the owner lint a private site', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create([
        'accept_all_label' => ' OK! ',
        'message' => ' ',
    ]);
    $url = route('sites.copy-linter', $site);

    $this->postJson($url)->assertUnauthorized();
    $this->actingAs(User::factory()->create())->postJson($url)->assertForbidden();
    $this->actingAs($owner)->postJson($url)
        ->assertOk()
        ->assertJsonPath('ok', false)
        ->assertJsonFragment(['key' => 'accept_all_label', 'status' => 'warn'])
        ->assertJsonFragment(['key' => 'message', 'status' => 'fail'])
        ->assertJsonFragment(['key' => 'readability', 'status' => 'pass', 'detail' => 'Not applicable; message is empty.']);
});

test('the linter flags unclear copy and gives an actionable fix', function (array $settings, string $key, string $status, string $detail) {
    $report = ConsentCopyLinter::report(CookieSite::factory()->make($settings));
    $check = array_column($report['checks'], null, 'key')[$key];

    expect($report['ok'])->toBe($status !== 'fail')
        ->and($check['status'])->toBe($status)
        ->and($check['detail'])->toContain($detail)
        ->and($check['fix'])->toBeString()->not->toBeEmpty();
})->with([
    [['heading' => '　'], 'heading', 'fail', 'empty'],
    [['heading' => 'COOKIE OPTIONS'], 'heading', 'warn', 'all caps'],
    [['heading' => str_repeat('Long heading ', 7)], 'heading', 'warn', '80 characters'],
    [['message' => 'We use cookies. Review your choices below.'], 'message', 'warn', 'purpose'],
    [['message' => 'We store choices.'], 'message', 'warn', '30 characters'],
    [['accept_all_label' => ''], 'accept_all_label', 'fail', 'empty'],
    [['reject_all_label' => ''], 'reject_all_label', 'fail', 'empty'],
    [['reject_all_label' => '“Nope!”'], 'reject_all_label', 'warn', 'rejecting'],
    [['reject_all_label' => 'Reject all of the optional cookies for this website'], 'reject_all_label', 'warn', '20 characters'],
    [['customize_label' => ''], 'customize_label', 'fail', 'empty'],
    [['save_preferences_label' => ''], 'save_preferences_label', 'fail', 'empty'],
    [['privacy_policy_url' => null], 'privacy_policy_url', 'warn', 'No privacy policy URL'],
    [['privacy_policy_url' => 'ftp://example.test/policy'], 'privacy_policy_url', 'warn', 'invalid'],
    [['heading' => 'Your GDPR choices'], 'jargon', 'warn', 'GDPR'],
    [['accept_all_label' => 'Accept and continue'], 'dark_pattern', 'warn', 'pushy'],
    [['reject_all_label' => 'Reject only if you must'], 'dark_pattern', 'warn', 'conditional'],
    [['message' => str_repeat('cookies ', 26).'!?'], 'readability', 'warn', '26.0'],
]);

test('the linter passes hidden labels and purposeful plain language', function (array $settings) {
    $site = CookieSite::factory()->make($settings + [
        'reject_all_label' => '',
        'message' => 'We use cookies to remember your choices! Analytics cookies help us understand site traffic.',
        'privacy_policy_url' => 'HTTPS://example.test/privacy',
    ]);

    $checks = array_column(ConsentCopyLinter::audit($site), null, 'key');

    expect(array_unique(array_column($checks, 'status')))->toBe(['pass'])
        ->and($checks['reject_all_label']['detail'])->toBe('The reject button is hidden for this mode/setting.');
})->with([
    [['compliance_mode' => 'notice_only', 'customize_label' => '']],
    [['show_reject_all' => false]],
]);
