<?php

use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validSitePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Acme Docs',
        'domain' => 'docs.acme.test',
        'compliance_mode' => 'opt_in',
        'position' => 'bottom_right',
        'theme' => 'dark',
        'accent_color' => '#059669',
        'heading' => 'Cookie Preferences',
        'message' => 'We use cookies to improve documentation and measure usage.',
        'accept_all_label' => 'Accept All',
        'reject_all_label' => 'Reject Non-Essential',
        'customize_label' => 'Customize',
        'save_preferences_label' => 'Save Choices',
        'privacy_policy_url' => 'https://docs.acme.test/privacy',
        'show_reject_all' => true,
        'show_close_button' => true,
        'respect_dnt' => true,
        'respect_gpc' => true,
        'auto_block_scripts' => true,
        'consent_expiry_days' => 180,
        'categories' => CookieSite::defaultCategories(),
    ], $overrides);
}

test('authenticated user can create, update, export, and delete a cookie site', function () {
    $user = User::factory()->create();

    $createResponse = $this->actingAs($user)->post('/sites', [
        'name' => 'Acme Marketing',
        'domain' => 'acme.test',
        'compliance_mode' => 'opt_in',
    ]);

    $site = CookieSite::where('user_id', $user->id)->firstOrFail();
    $createResponse->assertRedirect('/?site='.$site->public_key);
    expect($site->public_key)->toStartWith('cb_');

    $this->actingAs($user)
        ->get('/?site='.$site->public_key)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Studio', false)
            ->where('activeSite.id', $site->id)
            ->where('canEditActive', true)
        );

    $this->actingAs($user)
        ->put('/sites/'.$site->id, validSitePayload())
        ->assertRedirect('/?site='.$site->public_key);

    $site->refresh();
    expect($site->name)->toBe('Acme Docs');
    expect($site->theme)->toBe('dark');
    expect($site->consent_expiry_days)->toBe(180);
    expect($site->consent_version)->toBe(2);

    $export = $this->actingAs($user)->getJson('/sites/'.$site->id.'/export');
    $export->assertOk()
        ->assertJsonPath('schema', 'cookiebanner/v1')
        ->assertJsonPath('license', 'MIT')
        ->assertJsonPath('config.siteName', 'Acme Docs')
        ->assertJsonPath('config.domain', 'docs.acme.test');

    $this->actingAs($user)
        ->delete('/sites/'.$site->id)
        ->assertRedirect('/');

    $this->assertDatabaseMissing('cookie_sites', ['id' => $site->id]);
});

test('user cannot update or delete another users site and saving demo forks a new owned site', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();
    $demo = CookieSite::factory()->demo()->create();

    $this->actingAs($other)->put('/sites/'.$site->id, validSitePayload())->assertForbidden();
    $this->actingAs($other)->delete('/sites/'.$site->id)->assertForbidden();
    $this->actingAs($other)->getJson('/sites/'.$site->id.'/export')->assertForbidden();
    $this->actingAs($owner)->delete('/sites/'.$demo->id)->assertForbidden();

    $forkResponse = $this->actingAs($owner)->put('/sites/'.$demo->id, validSitePayload(['name' => 'Forked Demo']));
    $forked = CookieSite::where('user_id', $owner->id)->where('name', 'Forked Demo')->firstOrFail();
    expect($forked->is_demo)->toBeFalse();
    $forkResponse->assertRedirect('/?site='.$forked->public_key);
});

test('guest can export demo site config and create session-owned site', function () {
    $demo = CookieSite::factory()->demo()->create();

    $this->getJson('/sites/'.$demo->id.'/export')
        ->assertOk()
        ->assertJsonPath('config.publicKey', $demo->public_key);

    $response = $this->post('/sites', ['name' => 'Guest Site', 'domain' => 'guest.test']);
    $site = CookieSite::where('name', 'Guest Site')->firstOrFail();
    $response->assertRedirect('/?site='.$site->public_key);
    expect($site->owner_token)->not->toBeNull();
});

test('session ownership applies only to guest sites and its token stays server-side', function () {
    $owner = User::factory()->create();
    $guest = CookieSite::factory()->create(['owner_token' => 'current-session']);
    $owned = CookieSite::factory()->for($owner)->create(['owner_token' => 'current-session']);

    $this->withSession(['cb_owner_token' => 'current-session'])
        ->get('/?site='.$owned->public_key)
        ->assertInertia(fn ($page) => $page
            ->component('Studio', false)
            ->where('activeSite.id', $guest->id)
            ->missing('activeSite.owner_token')
            ->has('sites', 2)
        );

    $this->getJson('/sites/'.$owned->id.'/export')->assertForbidden();
    $this->put('/sites/'.$owned->id, validSitePayload())->assertForbidden();
    $this->delete('/sites/'.$owned->id)->assertForbidden();
});

test('updates increment the persisted consent version even from a stale model', function () {
    $site = CookieSite::factory()->create();
    $stale = CookieSite::findOrFail($site->id);

    $site->applyBannerConfig(['heading' => 'First change']);
    $stale->applyBannerConfig(['categories' => [CookieSite::defaultCategories()[0]]]);

    expect($site->refresh()->consent_version)->toBe(3)
        ->and($site->heading)->toBe('First change')
        ->and($site->categories)->toHaveCount(1);
});
