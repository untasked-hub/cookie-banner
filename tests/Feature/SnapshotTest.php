<?php

use App\Models\BannerSnapshot;
use App\Models\ConsentEvent;
use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

test('creating and publishing a site captures immutable configurations', function () {
    $site = CookieSite::factory()->create(['heading' => 'Original heading']);
    $first = $site->snapshots()->sole();

    expect($first->version)->toBe(1)
        ->and($first->config)->toBe($site->toEmbedConfig())
        ->and($first->config['consentVersion'])->toBe(1)
        ->and($first->cookieSite->is($site))->toBeTrue()
        ->and(BannerSnapshot::snapshotFor($site)->is($first))->toBeTrue();

    $stale = $site->fresh();
    $site->applyBannerConfig(['heading' => 'Revised heading']);
    $latest = $site->snapshots()->where('version', 2)->sole();

    expect($site->consent_version)->toBe(2)
        ->and($latest->config)->toBe($site->toEmbedConfig())
        ->and($latest->config['heading'])->toBe('Revised heading')
        ->and($first->refresh()->config['heading'])->toBe('Original heading');

    $stale->applyBannerConfig(['message' => 'Revised message']);
    expect($stale->snapshots()->where('version', 3)->sole()->config)->toBe($stale->toEmbedConfig())
        ->and($stale->heading)->toBe('Revised heading');

    expect(fn () => $first->update(['config' => $latest->config]))->toThrow(LogicException::class);
});

test('the migration backfills existing sites at their live versions', function () {
    $migration = require database_path('migrations/2026_11_27_000005_create_banner_snapshots_table.php');
    $migration->down();
    foreach ([0, 4] as $version) {
        DB::table('cookie_sites')->insert(CookieSite::factory()->make(['consent_version' => $version])->getAttributes());
    }

    $migration->up();

    foreach (CookieSite::all() as $site) {
        $snapshot = $site->snapshots()->sole();
        expect($snapshot->config)->toBe($site->toEmbedConfig())
            ->and($snapshot->version)->toBe($site->consent_version)
            ->and($snapshot->change_note)->toBeNull();
    }
    expect(BannerSnapshot::orderBy('version')->pluck('version')->all())->toBe([1, 4]);
});

test('consent links to the current or previously rendered version', function () {
    $site = CookieSite::factory()->create();
    $site->applyBannerConfig(['categories' => [], 'compliance_mode' => 'notice_only']);
    $endpoint = '/api/consent/'.$site->public_key;
    $choice = ['action' => 'custom', 'accepted_categories' => ['analytics']];

    $this->get('/embed/'.$site->public_key.'.js')
        ->assertSee('consent_version: CONFIG.consentVersion', false);

    $current = $this->postJson($endpoint, $choice)->assertCreated();
    $earlier = $this->postJson($endpoint, $choice + ['consent_version' => 1])
        ->assertCreated()
        ->assertJsonPath('accepted_categories', ['necessary', 'analytics']);
    $this->postJson($endpoint, $choice + ['consent_version' => 3])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('consent_version');

    expect(ConsentEvent::findOrFail($current->json('event_id'))->snapshot()->version)->toBe(2);
    $event = ConsentEvent::findOrFail($earlier->json('event_id'));
    expect($event->consent_version)->toBe(1)
        ->and($event->snapshot()->version)->toBe(1)
        ->and($event->compliance_mode)->toBe('opt_in');
});

test('studio lists snapshots and exports the stored revision to the site owner', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create(['heading' => 'Original heading']);
    $snapshot = $site->snapshots()->sole();
    $site->applyBannerConfig(['heading' => 'Revised heading']);
    $foreign = CookieSite::factory()->create()->snapshots()->sole();
    $url = "/sites/{$site->id}/snapshots/{$snapshot->id}/export";

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($owner)->get($url)
        ->assertOk()
        ->assertDownload("cookiebanner-{$site->public_key}-v1.json")
        ->assertExactJson($snapshot->config);
    $this->get("/sites/{$site->id}/snapshots/{$foreign->id}/export")->assertNotFound();

    $this->get('/?site='.$site->public_key)->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Studio', false)
        ->has('snapshots', 2)
        ->where('snapshots.0.version', 2)
        ->where('snapshots.0.heading', 'Revised heading')
        ->where('snapshots.0.is_current', true)
        ->where('snapshots.1.is_current', false)
    );
});

test('consent export preserves legacy versions and includes matching snapshot dates', function () {
    $site = CookieSite::factory()->demo()->create(['consent_version' => 3]);
    $snapshot = $site->snapshots()->sole();
    ConsentEvent::factory()->for($site)->create(['consent_version' => 3]);
    ConsentEvent::factory()->for($site)->create(['consent_version' => 2, 'created_at' => now()->subDay()]);

    $this->getJson("/sites/{$site->id}/events/export")
        ->assertOk()
        ->assertJsonPath('events.0.snapshot_created_at', $snapshot->created_at->toISOString())
        ->assertJsonPath('events.1.consent_version', 2)
        ->assertJsonPath('events.1.snapshot_created_at', null);
});

test('workspace snapshot reads require a token and scope snapshots to the owned site', function () {
    $owner = User::factory()->create();
    $site = CookieSite::factory()->for($owner)->create();
    $snapshot = $site->snapshots()->sole();
    $other = CookieSite::factory()->create();
    $foreign = $other->snapshots()->sole();
    $url = "/api/v1/sites/{$site->public_key}/snapshots";

    $this->getJson($url)->assertUnauthorized();
    $this->withToken($owner->issueApiToken())->getJson($url)
        ->assertOk()
        ->assertJsonPath('data.0.id', $snapshot->id);
    $this->getJson("$url/{$snapshot->id}")->assertOk()->assertJsonPath('snapshot.config', $snapshot->config);
    $this->getJson("$url/{$foreign->id}")->assertNotFound();
    $this->getJson("/api/v1/sites/{$other->public_key}/snapshots")->assertNotFound();
});
