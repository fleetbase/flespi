<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Http\Controllers\FleetOpsController;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Illuminate\Http\Request;

class EventController extends FleetOpsController
{
    /**
     * The resource to query.
     *
     * @var string
     */
    public $resource = 'vehicle_device_event';

    public function all(Request $request)
    {
        $limit = $request->input('limit', 20);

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
        )->where('provider', 'flespi')->with(['device.vehicle'])->paginate($limit);

        $this->resource::wrap($this->resourcePluralName);
        return $this->resource::collection($events);
    }

    public function resolveEvents(Request $request) {
        $events = $request->array('events');
        $comment = $request->input('comment');

       $result = VehicleDeviceEvent::whereIn('uuid', $events)->update([
        'resolved_at' => now(),
        'comment' => $comment
       ]);

        return response()->json(['result' => $result]);
    }
}
