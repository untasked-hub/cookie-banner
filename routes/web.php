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

Route::post('/sites', [CookieStudioController::class, 'store'])->name('sites.store');
Route::put('/sites/{cookieSite}', [CookieStudioController::class, 'update'])->name('sites.update');
Route::delete('/sites/{cookieSite}', [CookieStudioController::class, 'destroy'])->name('sites.destroy');
Route::get('/sites/{cookieSite}/export', [CookieStudioController::class, 'export'])->name('sites.export');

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
    Route::post('/api/consent/{publicKey}', [PublicConsentController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('consent.store');
});
