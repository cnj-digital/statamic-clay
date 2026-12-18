<?php

declare(strict_types=1);

namespace Cnj\StatamicClay;

use Cnj\StatamicClay\Commands\ConnectCommand;
use Cnj\StatamicClay\Http\Middleware\VerifyClaySecret;
use Cnj\StatamicClay\Support\ConnectionStore;
use Cnj\StatamicClay\Support\EntryResolver;
use Cnj\StatamicClay\Support\PairingClient;
use Illuminate\Support\Facades\Route;
use Statamic\CP\Navigation\Nav as CpNav;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Statamic\Providers\AddonServiceProvider;

final class ServiceProvider extends AddonServiceProvider
{
    protected $commands = [
        ConnectCommand::class,
    ];

    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',
    ];

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__.'/../config/clay.php', 'clay');

        $this->app->singleton(ConnectionStore::class);
        $this->app->singleton(EntryResolver::class);
        $this->app->singleton(PairingClient::class);
    }

    public function bootAddon(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'clay');

        $this->publishes([
            __DIR__.'/../config/clay.php' => config_path('clay.php'),
        ], 'clay-config');

        Route::prefix('api/clay')
            ->middleware(['api', VerifyClaySecret::class])
            ->group(__DIR__.'/../routes/api.php');

        Permission::register('configure clay')
            ->label('Configure Clay integration');

        Nav::extend(static function (CpNav $nav): void {
            $item = $nav->create('Clay');
            $item->section('Tools');
            $item->route('clay.index');
            $item->can('configure clay');
            $item->icon('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"><path d="M17.58 6.6a7.5 7.5 0 1 0 0 10.8" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/></svg>');
        });
    }
}
