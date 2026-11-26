<?php

use App\Services\SiteOnboardingService;

test('normalizeDomain accepts bare hosts, urls, ports and casing', function () {
    $service = app(SiteOnboardingService::class);

    expect($service->normalizeDomain('https://Docs.Acme.IO/pricing?ref=1'))->toBe('docs.acme.io')
        ->and($service->normalizeDomain('acme.io/'))->toBe('acme.io')
        ->and($service->normalizeDomain('  http://localhost:8080/app '))->toBe('localhost')
        ->and($service->normalizeDomain('acme.io.'))->toBe('acme.io');
});

test('suggestName derives a readable site name from the host', function () {
    $service = app(SiteOnboardingService::class);

    expect($service->suggestName('docs.acme.io'))->toBe('Docs')
        ->and($service->suggestName('acme.io'))->toBe('Acme')
        ->and($service->suggestName('my-cool-app.dev'))->toBe('My Cool App')
        ->and($service->suggestName('acme.co.uk'))->toBe('Acme');
});

test('default message names the site and domain', function () {
    $service = app(SiteOnboardingService::class);
    $message = $service->defaultMessage('Acme Docs', 'docs.acme.io');

    expect($message)->toContain('Acme Docs')->toContain('docs.acme.io');
});
