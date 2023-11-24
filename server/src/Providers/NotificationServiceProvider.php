<?php

namespace Fleetbase\Flespi\Providers;

use Fleetbase\FleetOps\Providers\FleetOpsServiceProvider;
use Fleetbase\Flespi\FlespiEventHandler;
use Fleetbase\Providers\CoreServiceProvider;

if (!class_exists(CoreServiceProvider::class)) {
    throw new \Exception('Flespi cannot be loaded without `fleetbase/core-api` installed!');
}

if (!class_exists(FleetOpsServiceProvider::class)) {
    throw new \Exception('Flespi cannot be loaded without `fleetbase/fleetops-api` installed!');
}

/**
 * Flespi extension service provider.
 */
class NotificationServiceProvider extends CoreServiceProvider
{
    public function register()
    {
        FlespiEventHandler::setup();
    }

    public function boot()
    {
        FlespiEventHandler::registerEventsAsNotifications();
    }
}
