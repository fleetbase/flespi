
<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Http\Controllers\FleetOpsController;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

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
        // set the default limit
        $limit = $request->input('limit', 20);
        $code = $request->input('code');
        $vehicle = $request->input('vehicle');

        // get events config
        $eventSettings = Setting::lookup('flespi.event_settings', []);

        /** @var \Illuminate\Pagination\LengthAwarePaginator $paginatedEvents */
        $paginatedEvents = VehicleDeviceEvent::whereHas(
            'device',
            function ($q) {
                $q->whereHas(
                    'vehicle',
                    function ($q) {
                        $q->where('company_uuid', session('company'));
                    }
                );
            }
        )->where(
            function ($q) use ($code, $vehicle) {
                $q->where('provider', 'flespi');
                $q->whereNull('resolved_at');

                if ($code) {
                    $q->where('code', $code);
                }

                if ($vehicle) {
                    $q->whereHas('device', function ($q) use ($vehicle) {
                        $q->where('vehicle_uuid', $vehicle);
                    });
                }
            }
        )->with(['device.vehicle'])->paginate($limit);

        // get the device events collection
        $events = $paginatedEvents->getCollection();

        // map the config to each device event
        $transformedEvents = $events->map(function ($event) use ($eventSettings) {
            $event->config = Arr::first($eventSettings, function ($eventConfig) use ($event) {
                return data_get($eventConfig, 'code') === $event->code;
            });

            return $event;
        });

        // set the transformed events back to the paginator
        $paginatedEvents->setCollection($transformedEvents);

        $this->resource::wrap($this->resourcePluralName);
        return $this->resource::collection($paginatedEvents);
    }

    public function resolveEvents(Request $request)
    {
        $events = $request->array('events');
        $comment = $request->input('comment');

        $result = VehicleDeviceEvent::whereIn('uuid', $events)->update([
            'resolved_at' => now(),
            'comment' => $comment
        ]);

        return response()->json(['result' => $result]);
    }

    public function getFilterableEventCodes()
    {
        return VehicleDeviceEvent::selectRaw('distinct(code)')->get()->pluck('code');
    }

    public function getFilterableEventsVehicle(){
        return VehicleDeviceEvent::selectRaw('distinct(vehicle_device_uuid)')->get()->pluck('vehicle_uuid');
    }

}
