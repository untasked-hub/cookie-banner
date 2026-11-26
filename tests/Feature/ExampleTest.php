<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('home renders CookieBanner Studio with seeded demo site and analytics', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Studio', false)
            ->where('appName', 'CookieBanner')
            ->where('activeSite.is_demo', true)
            ->where('canEditActive', false)
            ->has('sites', 1)
            ->has('analytics.daily')
            ->where('analytics.total_events', fn ($count) => $count >= 1)
        );
});

test('health endpoint returns up status', function () {
    $this->get('/up')
        ->assertOk();
});
