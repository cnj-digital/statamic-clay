<?php

declare(strict_types=1);

use Cnj\StatamicClay\Http\Controllers\Api\ApplyController;
use Cnj\StatamicClay\Http\Controllers\Api\EntryController;
use Cnj\StatamicClay\Http\Controllers\Api\HealthController;
use Cnj\StatamicClay\Http\Controllers\Api\PreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('clay.api.health');
Route::post('/entry', EntryController::class)->name('clay.api.entry');
Route::post('/preview', PreviewController::class)->name('clay.api.preview');
Route::post('/apply', ApplyController::class)->name('clay.api.apply');
