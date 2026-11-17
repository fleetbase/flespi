<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Http\Controllers\FleetOpsController;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EventController extends FleetOpsController
{
    /**
     * The resource to query.
     *
     * @var string
     */
    public $resource = 'vehicle_device_event';

    /**
     * Retrieves a paginated list of all vehicle device events.
     *
     * @param Request $request the incoming HTTP request
     *
     * @return \Illuminate\Http\Response a paginated list of vehicle device events
     */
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
        $eventSettings = Setting::lookupCompany('flespi.event_settings', []);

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
        $transformedEvents = $this->transformEventsUsingSettings($eventSettings, $events);

        // set the transformed events back to the paginator
        $paginatedEvents->setCollection($transformedEvents);

        $this->resource::wrap($this->resourcePluralName);

        return $this->resource::collection($paginatedEvents);
    }

    /**
     * Transforms a collection of events using specified settings.
     *
     * @param array                          $eventSettings configuration settings for event transformation
     * @param \Illuminate\Support\Collection $events        collection of events to transform
     *
     * @return \Illuminate\Support\Collection transformed collection of events
     */
    public function transformEventsUsingSettings(array $eventSettings, \Illuminate\Support\Collection $events): \Illuminate\Support\Collection
    {
        $transformedEvents = $events->map(function ($event) use ($eventSettings) {
            // set default event
            $event->event = $event->code;

            // set default severity
            $event->severity = 0;

            // get configs
            $event->configs = array_filter($eventSettings, function ($eventConfig) use ($event) {
                $matcher = data_get($eventConfig, 'matcher');

                // check if event has match for config
                if (is_array($matcher)) {
                    $key   = data_get($matcher, 'key');
                    $value = (string) data_get($matcher, 'value');

                    return Utils::getFlespiEventPropertyAsString($event->payload, $key) === $value;
                }

                return false;
            });

            // set severity using last event config
            if (!empty($event->configs) && $lastEventConfig = Arr::last($event->configs)) {
                $event->severity = data_get($lastEventConfig, 'severity', 0);
            }

            // transform payload using configs
            $eventValues        = [];
            $transformedPayload = data_get($event, 'payload', []);
            foreach ($event->configs as $eventConfig) {
                $aliases = data_get($eventConfig, 'aliases', []);

                foreach ($aliases as $alias) {
                    $aliasProperty = data_get($alias, 'property');
                    $aliasValue    = data_get($alias, 'value');

                    if ($aliasValue) {
                        $eventValues[] = $aliasValue;
                    }

                    $transformedPayload[$aliasProperty] = $aliasValue;
                }
            }
            $event->transformedPayload = $transformedPayload;

            // set the alias values to the event
            if ($eventValues) {
                $event->event = implode(', ', $eventValues);
            }

            return $event;
        });

        return $transformedEvents;
    }

    /**
     * Resolves specified vehicle device events.
     *
     * @param Request $request the incoming HTTP request containing events and comment
     *
     * @return \Illuminate\Http\Response response indicating the result of the operation
     */
    public function resolveEvents(Request $request)
    {
        $events  = $request->inputArray('events');
        $comment = $request->input('comment');

        $result = VehicleDeviceEvent::whereIn('uuid', $events)->update([
            'resolved_at' => now(),
            'comment'     => $comment,
        ]);

        return response()->json(['result' => $result]);
    }

    /**
     * Retrieves a list of distinct event codes.
     *
     * @return \Illuminate\Http\Response list of distinct event codes
     */
    public function getFilterableEventCodes()
    {
        return VehicleDeviceEvent::selectRaw('distinct(code)')->get()->pluck('code');
    }

    /**
     * Retrieves a list of distinct vehicle device UUIDs.
     *
     * @return \Illuminate\Http\Response list of distinct vehicle device UUIDs
     */
    public function getFilterableEventsVehicle()
    {
        return VehicleDeviceEvent::selectRaw('distinct(vehicle_device_uuid)')->get()->pluck('vehicle_device_uuid');
    }

    /**
     * Retrieves all unique properties from vehicle device events.
     *
     * @return \Illuminate\Http\Response list of all unique event properties
     */
    public function getAllEventProperties()
    {
        $companyUuid = session('company');
        if (!$companyUuid) {
            return response()->error('No company context provided');
        }

        $query = 'SELECT DISTINCT JSON_UNQUOTE(JSON_KEYS(e.payload)) AS `key`
              FROM vehicle_device_events e
              INNER JOIN vehicle_devices d ON e.vehicle_device_uuid = d.uuid
              INNER JOIN vehicles v ON d.vehicle_uuid = v.uuid
              WHERE v.company_uuid = :companyUuid';

        $results = DB::select($query, ['companyUuid' => $companyUuid]);

        $allKeys = [];
        foreach ($results as $result) {
            $keys = json_decode($result->key);
            if (is_array($keys)) {
                $allKeys = array_merge($allKeys, $keys);
            }
        }

        $uniqueKeys = array_values(array_unique($allKeys));

        return response()->json($uniqueKeys);
    }
}
