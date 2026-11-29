<?php

use App\Http\Controllers\Api\V1\SiteApiController;
use App\Http\Controllers\Api\V1\WorkspaceApiController;
use Illuminate\Support\Facades\Route;

/*
| Agent-first JSON API. Everything an automation client needs to go from
| "no account" to "consent banner installed" lives under /api/v1.
| Authentication is a bearer workspace token, never a browser session.
*/

Route::get('/', [WorkspaceApiController::class, 'docs'])->name('api.v1.docs');

Route::post('/register', [WorkspaceApiController::class, 'register'])
    ->middleware('throttle:20,1')
    ->name('api.v1.register');

Route::post('/token', [WorkspaceApiController::class, 'token'])
    ->middleware('throttle:20,1')
    ->name('api.v1.token');

Route::middleware('api.token')->group(function (): void {
    Route::get('/me', [WorkspaceApiController::class, 'me'])->name('api.v1.me');
    Route::post('/token/rotate', [WorkspaceApiController::class, 'rotate'])->name('api.v1.token.rotate');

    Route::get('/sites', [SiteApiController::class, 'index'])->name('api.v1.sites.index');
    Route::post('/sites', [SiteApiController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('api.v1.sites.store');
    Route::get('/sites/{cookieSite}', [SiteApiController::class, 'show'])->name('api.v1.sites.show');
    Route::patch('/sites/{cookieSite}', [SiteApiController::class, 'update'])->name('api.v1.sites.update');
    Route::delete('/sites/{cookieSite}', [SiteApiController::class, 'destroy'])->name('api.v1.sites.destroy');
    Route::post('/sites/{cookieSite}/verify', [SiteApiController::class, 'verify'])
        ->middleware('throttle:30,1')
        ->name('api.v1.sites.verify');
    Route::get('/sites/{cookieSite}/verification', [SiteApiController::class, 'verification'])->name('api.v1.sites.verification');
    Route::get('/sites/{cookieSite}/analytics', [SiteApiController::class, 'analytics'])->name('api.v1.sites.analytics');
    Route::get('/sites/{cookieSite}/snapshots', [SiteApiController::class, 'snapshots'])->name('api.v1.sites.snapshots.index');
    Route::get('/sites/{cookieSite}/snapshots/{snapshot}', [SiteApiController::class, 'snapshot'])
        ->whereNumber('snapshot')
        ->name('api.v1.sites.snapshots.show');
    Route::get('/sites/{cookieSite}/events', [SiteApiController::class, 'events'])->name('api.v1.sites.events');
});
