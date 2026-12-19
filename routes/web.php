<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignController;
use App\Services\Designs\DesignCatalog;
use Illuminate\Support\Facades\Route;

// Authentication (single account created with `php artisan occ:user`, no registration).
Route::middleware('guest')->controller(LoginController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Design proposals viewer (see AGENTS.md §Front/UI): public, fake data only.
Route::controller(DesignController::class)->prefix('designs')->name('designs.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{proposal}', 'show')->name('show')->where('proposal', DesignCatalog::PROPOSAL_PATTERN);
    Route::get('{proposal}/{variant}', 'variant')->name('variant')
        ->where(['proposal' => DesignCatalog::PROPOSAL_PATTERN, 'variant' => DesignCatalog::VARIANT_PATTERN]);
});

// Everything below requires the account (/up stays public, see bootstrap/app.php).
Route::middleware('auth')->group(function () {
    // App pages (content arrives with the matching roadmap steps).
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::view('/docker', 'pages.docker')->name('docker');
    Route::view('/services', 'pages.services')->name('services');
    Route::view('/alertes', 'pages.alerts')->name('alerts');
    Route::view('/reglages', 'pages.settings')->name('settings');
});
