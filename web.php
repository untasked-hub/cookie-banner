<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CookieStudioController;
use App\Http\Controllers\PublicConsentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CookieStudioController::class, 'index'])->name('home');

Route::post('/sites', [CookieStudioController::class, 'store'])->name('sites.store');
Route::put('/sites/{cookieSite}', [CookieStudioController::class, 'update'])->name('sites.update');
Route::delete('/sites/{cookieSite}', [CookieStudioController::class, 'destroy'])->name('sites.destroy');
Route::get('/sites/{cookieSite}/export', [CookieStudioController::class, 'export'])->name('sites.export');

Route::post('/auth/register', [AuthController::class, 'register'])->name('register');
Route::post('/auth/login', [AuthController::class, 'login'])->name('login');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/embed/{publicKey}.js', [PublicConsentController::class, 'embed'])->name('embed.script');
Route::options('/api/consent/{publicKey}', [PublicConsentController::class, 'options'])->name('consent.options');
Route::post('/api/consent/{publicKey}', [PublicConsentController::class, 'store'])->name('consent.store');
