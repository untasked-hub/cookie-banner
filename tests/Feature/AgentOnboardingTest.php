<?php

use App\Models\CookieSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('api guide documents the shortest path from nothing to an installed banner', function () {
    $this->getJson('/api/v1')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('auth.type', 'bearer')
        ->assertJsonStructure([
            'quickstart',
            'curl' => ['register'],
            'endpoints',
        ]);
});

test('an agent can register with only an email and a domain and immediately receive an embed tag', function () {
    $response = $this->postJson('/api/v1/register', [
        'email' => 'builder@example.com',
        'domain' => 'https://docs.acme.io/getting-started',
    ]);

    $response->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('workspace.email', 'builder@example.com')
        ->assertJsonPath('site.domain', 'docs.acme.io')
        ->assertJsonPath('site.name', 'Docs');

    $token = $response->json('token');
    expect($token)->toBeString()->toStartWith('cb_live_');
    expect($response->json('install.script_tag'))->toContain('/embed/'.$response->json('site.public_key').'.js');

    $user = User::where('email', 'builder@example.com')->firstOrFail();
    expect($user->api_token_hash)->toBe(User::hashApiToken($token));
    expect($user->name)->not->toBe('');

    // The credentials handed back can be used for the browser studio too.
    expect($response->json('password'))->toBeString()->not->toBeEmpty();
});

test('register without a domain still issues a token and explains the next call', function () {
    $response = $this->postJson('/api/v1/register', ['email' => 'agent@example.com'])
        ->assertCreated()
        ->assertJsonPath('ok', true);

    expect($response->json('site'))->toBeNull();
    expect($response->json('next_steps'))->not->toBeEmpty();
});

test('registration rejects duplicate emails and invalid domains', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/v1/register', ['email' => 'taken@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/register', ['email' => 'bad@example.com', 'domain' => 'not a domain'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('domain');
});

test('a bearer token can be used with curl semantics and is the only credential needed', function () {
    $token = $this->postJson('/api/v1/register', ['email' => 'curl@example.com'])
        ->json('token');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('workspace.email', 'curl@example.com')
        ->assertJsonPath('sites', []);
});

test('missing or unknown tokens are rejected with actionable guidance', function () {
    $this->getJson('/api/v1/sites')
        ->assertUnauthorized()
        ->assertJsonPath('error', 'unauthorized');

    $this->withHeader('Authorization', 'Bearer cb_live_nope')
        ->getJson('/api/v1/sites')
        ->assertUnauthorized();
});

test('token endpoint exchanges email and password for a token and rotates it', function () {
    $user = User::factory()->create(['email' => 'human@example.com', 'password' => 'longpassword1']);

    $this->postJson('/api/v1/token', ['email' => 'human@example.com', 'password' => 'wrong-password'])
        ->assertUnauthorized();

    $first = $this->postJson('/api/v1/token', ['email' => 'human@example.com', 'password' => 'longpassword1'])
        ->assertOk()
        ->json('token');

    $this->withHeader('Authorization', 'Bearer '.$first)
        ->getJson('/api/v1/me')
        ->assertOk();

    $second = $this->withHeader('Authorization', 'Bearer '.$first)
        ->postJson('/api/v1/token/rotate')
        ->assertOk()
        ->json('token');

    // Rotating invalidates the previous token.
    $this->withHeader('Authorization', 'Bearer '.$first)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();

    $this->withHeader('Authorization', 'Bearer '.$second)
        ->getJson('/api/v1/me')
        ->assertOk();
});

test('agent can create, list, patch and delete sites by public key', function () {
    $token = $this->postJson('/api/v1/register', ['email' => 'multi@example.com'])->json('token');
    $headers = ['Authorization' => 'Bearer '.$token];

    $created = $this->withHeaders($headers)
        ->postJson('/api/v1/sites', ['domain' => 'app.example.com'])
        ->assertCreated()
        ->assertJsonPath('site.domain', 'app.example.com')
        ->assertJsonPath('site.name', 'App')
        ->assertJsonPath('site.status', 'live');

    $key = $created->json('site.public_key');

    expect($created->json('install.script_tag'))->toContain($key);
    expect($created->json('next_steps'))->not->toBeEmpty();

    $this->withHeaders($headers)->getJson('/api/v1/sites')
        ->assertOk()
        ->assertJsonCount(1, 'sites');

    $this->withHeaders($headers)
        ->patchJson('/api/v1/sites/'.$key, [
            'heading' => 'Cookies, but friendlier',
            'position' => 'bottom_bar',
            'theme' => 'dark',
        ])
        ->assertOk()
        ->assertJsonPath('site.config.heading', 'Cookies, but friendlier')
        ->assertJsonPath('site.config.position', 'bottom_bar');

    $site = CookieSite::where('public_key', $key)->firstOrFail();
    expect($site->consent_version)->toBe(2);

    // The resulting embed script serves the updated copy on the public path.
    $this->get('/embed/'.$key.'.js')
        ->assertOk()
        ->assertSee('Cookies, but friendlier', false);

    $this->withHeaders($headers)->getJson('/api/v1/sites/'.$key.'/analytics')
        ->assertOk()
        ->assertJsonPath('public_key', $key);

    $this->withHeaders($headers)->deleteJson('/api/v1/sites/'.$key)->assertOk();
    $this->withHeaders($headers)->getJson('/api/v1/sites/'.$key)->assertNotFound();
});

test('agents cannot touch sites owned by another workspace', function () {
    $mine = $this->postJson('/api/v1/register', ['email' => 'mine@example.com', 'domain' => 'mine.example.com'])->json('token');
    $theirs = $this->postJson('/api/v1/register', ['email' => 'theirs@example.com', 'domain' => 'theirs.example.com']);
    $theirKey = $theirs->json('site.public_key');

    $this->withHeader('Authorization', 'Bearer '.$mine)
        ->patchJson('/api/v1/sites/'.$theirKey, ['heading' => 'Hijacked'])
        ->assertNotFound();

    $this->withHeader('Authorization', 'Bearer '.$mine)
        ->getJson('/api/v1/sites/'.$theirKey.'/analytics')
        ->assertNotFound();
});

test('browser signup with a domain lands on a ready studio with the embed tag', function () {
    $response = $this->post('/auth/register', [
        'email' => 'founder@example.com',
        'password' => 'longpassword1',
        'domain' => 'https://shop.example.com/products',
    ]);

    $site = CookieSite::where('domain', 'shop.example.com')->firstOrFail();

    $response->assertRedirect('/?site='.$site->public_key);
    $this->assertAuthenticated();

    $this->get('/?site='.$site->public_key)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Studio', false)
            ->where('activeSite.public_key', $site->public_key)
            ->where('activeSite.is_demo', false)
            ->where('install.script_url', fn (string $url) => str_contains($url, '/embed/'.$site->public_key.'.js'))
            ->where('install.script_tag', fn (string $tag) => str_contains($tag, '<script'))
            ->has('nextSteps')
            ->has('apiDocsUrl')
        );
});

test('signup without a domain still works and a site can be added straight away', function () {
    $this->post('/auth/register', [
        'email' => 'later@example.com',
        'password' => 'longpassword1',
    ])->assertRedirect('/');

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Studio', false)
        ->where('activeSite.is_demo', true)
    );

    $this->post('/sites', ['domain' => 'later.example.com'])
        ->assertRedirect();

    expect(CookieSite::where('domain', 'later.example.com')->exists())->toBeTrue();
});

test('a site created before signup is claimed by the new account', function () {
    $this->post('/sites', ['domain' => 'guest.example.com'])->assertRedirect();
    $guestSite = CookieSite::where('domain', 'guest.example.com')->firstOrFail();
    expect($guestSite->user_id)->toBeNull();

    $this->post('/auth/register', [
        'email' => 'claimer@example.com',
        'password' => 'longpassword1',
    ])->assertRedirect('/?site='.$guestSite->public_key);

    expect($guestSite->refresh()->user_id)->toBe(User::where('email', 'claimer@example.com')->value('id'));
});

test('registration generates a display name and rejects short passwords', function () {
    $this->post('/auth/register', [
        'email' => 'jane.doe@example.com',
        'password' => 'longpassword1',
    ])->assertRedirect('/');

    expect(User::where('email', 'jane.doe@example.com')->value('name'))->toBe('Jane Doe');

    $this->post('/auth/logout');

    $this->post('/auth/register', [
        'email' => 'shorty@example.com',
        'password' => 'short',
    ])->assertSessionHasErrors('password');
});

test('a browser login alone does not authenticate the workspace API', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/v1/sites')
        ->assertUnauthorized();
});

test('site patches reject malformed domains and duplicate category keys', function () {
    $user = User::factory()->create();
    $site = CookieSite::factory()->for($user)->create();
    $url = '/api/v1/sites/'.$site->public_key;
    $category = CookieSite::defaultCategories()[0];

    $this->withToken($user->issueApiToken())
        ->patchJson($url, ['domain' => 'ftp://example.com', 'categories' => [$category, $category]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['domain', 'categories.0.key']);
});

test('web registration validates a domain and rejects passwords exceeding the bcrypt byte limit', function () {
    $this->post('/auth/register', [
        'email' => 'invalid@example.com',
        'password' => str_repeat('é', 37),
        'domain' => 'invalid domain',
    ])->assertSessionHasErrors(['password', 'domain']);

    $this->assertDatabaseMissing('users', ['email' => 'invalid@example.com']);
});
