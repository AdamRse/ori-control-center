<?php

use App\Http\Controllers\DesignController;
use App\Services\Designs\DesignCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Design proposals viewer (see AGENTS.md §Front/UI).
Route::controller(DesignController::class)->prefix('designs')->name('designs.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{proposal}', 'show')->name('show')->where('proposal', DesignCatalog::PROPOSAL_PATTERN);
    Route::get('{proposal}/{variant}', 'variant')->name('variant')
        ->where(['proposal' => DesignCatalog::PROPOSAL_PATTERN, 'variant' => DesignCatalog::VARIANT_PATTERN]);
});
