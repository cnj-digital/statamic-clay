<?php

declare(strict_types=1);

use Cnj\StatamicClay\Http\Controllers\Cp\ClayConnectController;
use Cnj\StatamicClay\Http\Controllers\Cp\ClayManualPairController;
use Cnj\StatamicClay\Http\Controllers\Cp\ClayRotateSecretController;
use Cnj\StatamicClay\Http\Controllers\Cp\ClaySettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['statamic.cp.authenticated', 'can:configure clay'])
    ->prefix('clay')
    ->name('clay.')
    ->group(function (): void {
        Route::get('/', [ClaySettingsController::class, 'index'])->name('index');
        Route::post('/settings', [ClaySettingsController::class, 'update'])->name('settings.update');
        Route::post('/pair', ClayManualPairController::class)->name('pair');
        Route::post('/rotate', ClayRotateSecretController::class)->name('rotate');
        Route::post('/disconnect', [ClaySettingsController::class, 'destroy'])->name('disconnect');

        Route::get('/connect', [ClayConnectController::class, 'show'])->name('connect.show');
        Route::post('/connect', [ClayConnectController::class, 'store'])->name('connect.store');
    });
