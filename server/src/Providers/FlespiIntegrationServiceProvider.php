<?php

namespace Fleetbase\Flespi\Providers;

use Fleetbase\Providers\CoreServiceProvider;
use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;

if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('Flespi cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('Flespi cannot be loaded without `fleetbase/fleetops-api` installed!');
}

/**
 * Flespi extension service provider.
 */
class FlespiIntegrationServiceProvider extends CoreServiceProvider
{

    /**
     * The observers registered with the service provider.
     *
     * @var array
     */
    public $observers = [
        \Fleetbase\FleetOps\Models\VehicleDevice::class => \Fleetbase\Flespi\Observers\VehicleDeviceObserver::class,
    ];

    /**
     * Register any application services.
     *
     * Within the register method, you should only bind things into the
     * service container. You should never attempt to register any event
     * listeners, routes, or any other piece of functionality within the
     * register method.
     *
     * More information on this can be found in the Laravel documentation:
     * https://laravel.com/docs/8.x/providers
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(CoreServiceProvider::class);
        $this->app->register(FleetOpsServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerObservers();
        $this->registerExpansionsFrom(__DIR__ . '/../Expansions');
        $this->loadRoutesFrom(__DIR__ . '/../routes.php');
        $this->mergeConfigFrom(__DIR__ . '/../../config/flespi.php', 'flespi');
    }
}
