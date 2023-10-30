<?php

namespace Fleetbase\Flespi\Observers;

use Exception;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Flespi\Adapters\Stream;
use Illuminate\Support\Str;

class VehicleDeviceObserver
{
    /**
     * Handle the Vehicle "created" event.
     *
     * @param  \Fleetbase\FleetOps\Models\VehicleDevice  $vehicleDevice
     * @return void
     */
    public function created(VehicleDevice $vehicleDevice)
    {
        if ($vehicleDevice->device_provider === 'flespi') {
            try {
                Stream::assignDevice($vehicleDevice->device_id);
            } catch (Exception $e) {
                throw $e;
            }
        }
    }
    /**
     * Handle the Vehicle "created" event.
     *
     * @param  \Fleetbase\FleetOps\Models\VehicleDevice  $vehicleDevice
     * @return void
     */
    public function deleted(VehicleDevice $vehicleDevice)
    {
        if ($vehicleDevice->device_provider === 'flespi') {
            try {
                Stream::removeDevice($vehicleDevice->device_id);
            } catch (Exception $e) {
                // Silence the exception for now.
            }
        }
    }
}
