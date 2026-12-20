<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\DockerController;
use App\Http\Controllers\MetricController;
use App\Http\Controllers\PowerController;
use App\Http\Controllers\ServiceController;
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
    // Dashboard JSON (history charts, sparklines).
    Route::controller(MetricController::class)->prefix('metrics')->name('metrics.')->group(function () {
        Route::get('sparklines', 'sparklines')->name('sparklines');
        Route::get('{metric}', 'range')->name('range');
    });

    // Docker page: host containers through docker-proxy.
    Route::controller(DockerController::class)->prefix('docker')->group(function () {
        Route::get('/', 'index')->name('docker');
        Route::get('containers', 'containers')->name('docker.containers');
        Route::post('{container}/{action}', 'action')->name('docker.action');
    });
    // Services page: whitelisted systemd units (host-agent).
    Route::controller(ServiceController::class)->prefix('services')->group(function () {
        Route::get('/', 'index')->name('services');
        Route::get('units', 'units')->name('services.units');
        Route::post('{unit}/{action}', 'action')->name('services.action')->where('unit', '[A-Za-z0-9@._:-]+');
    });
    // Host reboot / poweroff (header).
    Route::post('/power/{action}', PowerController::class)->name('power');
    Route::view('/alertes', 'pages.alerts')->name('alerts');
    Route::view('/reglages', 'pages.settings')->name('settings');
});
