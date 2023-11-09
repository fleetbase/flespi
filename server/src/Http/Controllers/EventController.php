<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Http\Controllers\Controller;

class EventController extends Controller
{
    public function all()
    {
        $events = VehicleDeviceEvent::whereHas(
            'device',
            function ($q) {
                $q->whereHas(
                    'vehicle',
                    function ($q) {
                        $q->where('company_uuid', session('company'));
                    }
                );
            }
        )->where('provider', 'flespi')->with(['device.vehicle'])->get();

        return response()->json($events);
    }
}
