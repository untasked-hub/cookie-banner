<?php

use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('owners can download the complete editable configuration', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create(['owner_token' => 'private-token']);

    $this->freezeSecond();

    $response = $this->actingAs($owner)->get(route('sites.config.export', $site))
        ->assertOk()
        ->assertDownload('cookiebanner-config.json')
        ->assertJsonPath('schema_version', 'cookiebanner.config/v1');

    expect($response->json('exported_at'))->toBe(now()->toIso8601String());
    $response->assertExactJson([
        'schema_version' => 'cookiebanner.config/v1',
        'exported_at' => $response->json('exported_at'),
        'config' => $site->refresh()->only(array_keys(validSitePayload([
            'consent_log_retention_days' => null,
        ]))),
    ]);
});

test('an exported config can be imported without changing site identity or ownership', function () {
    $owner = User::factory()->create();
    $source = CookieSite::factory()->for($owner)->create([
        'heading' => 'Source site preferences',
        'privacy_policy_url' => null,
        'consent_log_retention_days' => 30,
    ]);
    $target = CookieSite::factory()->for($owner)->create(['owner_token' => 'target-token']);
    $document = $this->actingAs($owner)->getJson(route('sites.config.export', $source))->json();
    $config = $document['config'];

    $document['config'] += [
        'id' => $source->id,
        'user_id' => User::factory()->create()->id,
        'public_key' => $source->public_key,
        'owner_token' => 'replacement-token',
        'consent_version' => 99,
    ];

    $this->postJson(route('sites.config.import', $target), $document)
        ->assertOk()
        ->assertJsonPath('id', $target->id)
        ->assertJsonPath('user_id', $owner->id)
        ->assertJsonPath('public_key', $target->public_key)
        ->assertJsonPath('consent_version', 2)
        ->assertJsonMissingPath('owner_token')
        ->assertSessionHas('flash', 'Configuration imported.');

    expect($target->refresh()->only(array_keys($config)))->toEqual($config)
        ->and($target->owner_token)->toBe('target-token')
        ->and($target->snapshots()->where('version', 2)->exists())->toBeTrue();
});

test('import rejects an unsupported or missing schema version', function (array $schema) {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();

    $this->actingAs($owner)->postJson(route('sites.config.import', $site), $schema + [
        'config' => validSitePayload(),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('schema_version')
        ->assertJsonPath('message', 'The schema_version must be cookiebanner.config/v1.');

    expect($site->refresh()->consent_version)->toBe(1);
})->with([
    'unsupported version' => [['schema_version' => 'cookiebanner.config/v2']],
    'missing version' => [[]],
]);

test('import enforces existing field size, type and nested-key rules', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();
    $categories = CookieSite::defaultCategories();
    $categories[0]['unknown'] = true;

    $this->actingAs($owner)->postJson(route('sites.config.import', $site), [
        'schema_version' => 'cookiebanner.config/v1',
        'config' => validSitePayload([
            'heading' => str_repeat('a', 161),
            'show_reject_all' => ['invalid'],
            'categories' => $categories,
        ]),
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'config.heading',
        'config.show_reject_all',
        'config.categories.0',
    ]);

    expect($site->refresh()->consent_version)->toBe(1);
});

test('portable config is restricted to the authenticated owner', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();

    $this->getJson(route('sites.config.export', $site))->assertForbidden();
    $this->postJson(route('sites.config.import', $site))->assertForbidden();

    $this->actingAs(User::factory()->create());
    $this->getJson(route('sites.config.export', $site))->assertForbidden();
    $this->postJson(route('sites.config.import', $site))->assertForbidden();
});
