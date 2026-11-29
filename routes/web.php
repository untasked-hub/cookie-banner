<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CookieStudioController;
use App\Http\Controllers\PublicConsentController;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [CookieStudioController::class, 'index'])->name('home');
Route::inertia('/docs/agent-quickstart', 'Docs/AgentQuickstart')->name('docs.agent-quickstart');
Route::inertia('/docs/api', 'Docs/ApiReference')->name('docs.api');
Route::get('/doctor', [CookieStudioController::class, 'doctor'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('doctor.report');

Route::post('/sites', [CookieStudioController::class, 'store'])->name('sites.store');
Route::put('/sites/{cookieSite}', [CookieStudioController::class, 'update'])->name('sites.update');
Route::get('/sites/{cookieSite}/export-config', [CookieStudioController::class, 'exportConfig'])
    ->name('sites.config.export');
Route::post('/sites/{cookieSite}/import-config', [CookieStudioController::class, 'importConfig'])
    ->name('sites.config.import');
Route::post('/sites/{cookieSite}/accessibility-audit', [CookieStudioController::class, 'runAccessibilityAudit'])
    ->whereNumber('cookieSite')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('sites.accessibility-audit');
Route::post('/sites/{cookieSite}/copy-linter', [CookieStudioController::class, 'runCopyLinter'])
    ->whereNumber('cookieSite')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('sites.copy-linter');
Route::post('/sites/{cookieSite}/verify', [CookieStudioController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('sites.verify');
Route::delete('/sites/{cookieSite}', [CookieStudioController::class, 'destroy'])->name('sites.destroy');
Route::get('/sites/{cookieSite}/export', [CookieStudioController::class, 'export'])->name('sites.export');
Route::get('/sites/{cookieSite}/snapshots/{snapshot}/export', [CookieStudioController::class, 'exportSnapshot'])
    ->whereNumber('snapshot')
    ->scopeBindings()
    ->name('sites.snapshots.export');
Route::get('/sites/{cookieSite}/events/export', [CookieStudioController::class, 'exportEvents'])->name('sites.events.export');

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:20,1')->name('register');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('logout');

Route::withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    HandleInertiaRequests::class,
])->group(function (): void {
    Route::get('/embed/{publicKey}.js', [PublicConsentController::class, 'embed'])->name('embed.script');
    Route::options('/api/consent/{publicKey}', [PublicConsentController::class, 'options'])->name('consent.options');
    Route::options('/api/consent/{publicKey}/ping', [PublicConsentController::class, 'options'])->name('consent.ping.options');
    Route::post('/api/consent/{publicKey}/ping', [PublicConsentController::class, 'ping'])
        ->middleware('throttle:120,1,consent-ping:')
        ->name('consent.ping');
    Route::post('/api/consent/{publicKey}', [PublicConsentController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('consent.store');
});
