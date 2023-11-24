<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Http\Controllers\FleetOpsController;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Models\Setting;
use Fleetbase\Support\Utils;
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
        $limit     = $request->input('limit', 20);
        $code      = $request->input('code');
        $vehicle   = $request->input('vehicle');
        $createdAt = $request->input('created_at');

        // parse created at filter into a date range
        if ($createdAt) {
            try {
                $createdAt = Utils::dateRange($createdAt);
            } catch (\Throwable $e) {
                // set created at to null
                $createdAt = null;
            }
        }

        // get events config
        $eventSettings = Setting::lookup('flespi.event_settings', []);

        /** @var \Illuminate\Pagination\LengthAwarePaginator $paginatedEvents */
        $paginatedEvents = VehicleDeviceEvent::where(
            function ($q) use ($code, $vehicle, $createdAt) {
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

                if ($createdAt) {
                    if (is_array($createdAt)) {
                        $q->whereBetween('created_at', $createdAt);
                    } else {
                        $q->whereDate('created_at', $createdAt);
                    }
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
        $events  = $request->array('events');
        $comment = $request->input('comment');

        $result = VehicleDeviceEvent::whereIn('uuid', $events)->update([
            'resolved_at' => now(),
            'comment'     => $comment,
        ]);

        return response()->json(['result' => $result]);
    }

    public function getFilterableEventCodes()
    {
        return VehicleDeviceEvent::selectRaw('distinct(code)')->get()->pluck('code');
    }

    public function getFilterableEventsVehicle()
    {
        return VehicleDeviceEvent::selectRaw('distinct(vehicle_device_uuid)')->get()->pluck('vehicle_device_uuid');
    }
}
