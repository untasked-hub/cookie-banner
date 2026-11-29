<?php

use App\Models\CookieSite;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->site = CookieSite::factory()->create();
    $this->endpoint = '/api/consent/'.$this->site->public_key;
    $this->allKeys = array_column($this->site->categories, 'key');
    $this->requiredKeys = array_column(array_filter(
        $this->site->categories,
        fn (array $category) => $category['required'],
    ), 'key');
});

test('the public endpoint records the exact categories sent by each embed consent mode', function (string $action) {
    $optionalKeys = array_values(array_diff($this->allKeys, $this->requiredKeys));
    expect(count($optionalKeys))->toBeGreaterThan(1);

    // The embed sends all keys, required keys, or the checked preferences respectively.
    $accepted = match ($action) {
        'accept_all' => $this->allKeys,
        'reject_all' => $this->requiredKeys,
        'custom' => [$optionalKeys[0]],
    };
    $granted = match ($action) {
        'accept_all' => $this->allKeys,
        'reject_all' => $this->requiredKeys,
        'custom' => [...$this->requiredKeys, ...$accepted],
    };

    $this->postJson($this->endpoint, [
        'action' => $action,
        'accepted_categories' => $accepted,
    ])->assertCreated()->assertJsonPath('accepted_categories', $granted);

    $event = $this->site->consentEvents()->sole();
    expect($event->action)->toBe($action)
        ->and($event->accepted_categories)->toBe($granted)
        ->and($event->rejected_categories)->toBe(array_values(array_diff($this->allKeys, $granted)));
})->with(['accept_all', 'reject_all', 'custom']);

test('the public endpoint rejects an unknown action without recording consent', function () {
    $this->postJson($this->endpoint, [
        'action' => 'unknown',
        'accepted_categories' => $this->allKeys,
    ])->assertUnprocessable()->assertJsonValidationErrors('action');

    expect($this->site->consentEvents()->count())->toBe(0);
});

test('withdrawal after acceptance records a separate required-only event', function () {
    $acceptance = $this->postJson($this->endpoint, [
        'action' => 'accept_all',
        'accepted_categories' => $this->allKeys,
    ])->assertCreated();

    $withdrawal = $this->postJson($this->endpoint, [
        'action' => 'withdraw',
        'accepted_categories' => $this->requiredKeys,
    ])->assertCreated()->assertJsonPath('accepted_categories', $this->requiredKeys);

    $events = $this->site->consentEvents()->orderBy('id')->get();
    expect($events->pluck('id')->all())->toBe([$acceptance->json('event_id'), $withdrawal->json('event_id')])
        ->and($events->pluck('action')->all())->toBe(['accept_all', 'withdraw'])
        ->and($events->pluck('accepted_categories')->all())->toBe([$this->allKeys, $this->requiredKeys]);
});

test('the public embed wires consent choices and checks saved consent before granting a category', function () {
    $script = $this->get('/embed/'.$this->site->public_key.'.js')->assertOk()->getContent();

    expect($script)
        ->toContain("acceptBtn.onclick = function () { commitConsent('accept_all', allKeys()); }")
        ->toContain("rejectBtn.onclick = function () { commitConsent('reject_all', requiredKeys()); }")
        ->toContain("closeBtn.onclick = function () { commitConsent('dismiss', requiredKeys()); }")
        ->toContain("if (boxes[i].checked) picked.push(boxes[i].getAttribute('data-cb-cat'))")
        ->toContain("commitConsent('custom', picked)")
        ->toContain('withdrawBtn.onclick = withdrawConsent')
        ->toContain("sendTelemetry('withdraw', accepted)")
        ->toContain('var state = readSavedConsent();')
        ->toContain("catch (e) {}\n    return null;")
        ->toContain('if (state) unblockScripts(state.accepted || []);')
        ->toContain('return !!(state && state.accepted && state.accepted.indexOf(cat) !== -1);');
});

test('the public endpoint grants nothing and records no event when the decision is missing', function () {
    $this->postJson($this->endpoint, [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['action', 'accepted_categories'])
        ->assertJsonMissingPath('accepted_categories');

    $this->postJson($this->endpoint, ['action' => 'dismiss'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accepted_categories');

    expect($this->site->consentEvents()->count())->toBe(0);

    $this->postJson($this->endpoint, [
        'action' => 'dismiss',
        'accepted_categories' => [],
    ])->assertCreated()->assertJsonPath('accepted_categories', $this->requiredKeys);
});
