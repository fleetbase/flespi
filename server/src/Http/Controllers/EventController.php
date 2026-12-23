<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\DeviceEvent;
use Fleetbase\FleetOps\Traits\AuthorizesMethods;
use Fleetbase\Flespi\Support\FlespiDevices;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The flespi alarms of the signed-in company: Fleet-Ops device events whose provider is flespi,
 * named and ranked by the company's event rules, until someone resolves them.
 */
class EventController extends Controller
{
    use AuthorizesMethods;

    /** The most alarms one page may hold. */
    public const MAX_LIMIT = 200;

    public function __construct()
    {
        $this->authorizeMethods([
            'all'                        => ['list device-event', 'view device-event'],
            'getFilterableEventCodes'    => ['list device-event', 'view device-event'],
            'getFilterableEventsVehicle' => ['list device-event', 'view device-event'],
            'getAllEventProperties'      => ['view telematics-settings', 'update telematics-settings'],
            'resolveEvents'              => 'update device-event',
        ]);
    }

    /**
     * The open alarms, newest first, a page at a time.
     *
     * Filters: `code`, `vehicle` (a vehicle uuid), `created_at` (a date or "from,to"), `query`
     * (the alarm's code, device or vehicle), `page`, `limit`.
     */
    public function all(Request $request)
    {
        $limit     = max(1, min(static::MAX_LIMIT, (int) $request->input('limit', 50)));
        $code      = $request->input('code');
        $vehicle   = $request->input('vehicle');
        $createdAt = $request->input('created_at');
        $search    = trim((string) $request->input('query', ''));

        if ($createdAt) {
            try {
                $createdAt = Utils::dateRange($createdAt);
            } catch (\Throwable $e) {
                $createdAt = null;
            }
        }

        $query = $this->openEvents()->with(['device']);

        if ($code !== null && $code !== '') {
            $query->where('code', $code);
        }

        if ($vehicle) {
            $query->whereHas('device', fn (Builder $q) => $q->where('attachable_uuid', $vehicle));
        }

        if ($createdAt) {
            is_array($createdAt) ? $query->whereBetween('created_at', $createdAt) : $query->whereDate('created_at', $createdAt);
        }

        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('ident', 'like', $like)
                    ->orWhereHas('device', fn (Builder $d) => $d->where('name', 'like', $like)->orWhere('device_id', 'like', $like));
            });
        }

        $page   = $query->orderByDesc('created_at')->paginate($limit);
        $rules  = Setting::lookupCompany('flespi.event_settings', []);
        $events = $this->present($page->getCollection(), is_array($rules) ? $rules : []);

        return response()->json([
            'events' => $events->values(),
            'meta'   => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
                'from'         => $page->firstItem(),
                'to'           => $page->lastItem(),
            ],
        ]);
    }

    /**
     * Each event as the console shows it: its name and severity from the rules, its device and
     * the vehicle that device is in.
     */
    public function present(Collection $events, array $rules): Collection
    {
        $vehicles = [];

        return $this->transformEventsUsingSettings($rules, $events)->map(function (DeviceEvent $event) use (&$vehicles) {
            $device  = $event->device;
            $key     = $device?->uuid ?? '';
            $vehicle = $vehicles[$key] ??= FlespiDevices::vehicle($device);
            $payload = (array) ($event->payload ?? []);

            return [
                'uuid'               => $event->uuid,
                'public_id'          => $event->public_id,
                'code'               => $event->code,
                'event'              => $event->event,
                'severity'           => (int) $event->severity,
                'state'              => $event->state,
                'reason'             => $event->reason,
                'ident'              => $event->ident,
                'speed'              => Utils::getFlespiEventProperty($payload, 'position.speed'),
                'latitude'           => Utils::getFlespiEventProperty($payload, 'position.latitude'),
                'longitude'          => Utils::getFlespiEventProperty($payload, 'position.longitude'),
                'payload'            => $payload,
                'transformedPayload' => $event->transformedPayload,
                'rules'              => array_values($event->configs ?? []),
                'occurred_at'        => optional($event->occurred_at)->toIso8601String(),
                'created_at'         => optional($event->created_at)->toIso8601String(),
                'device'             => $device ? ['uuid' => $device->uuid, 'public_id' => $device->public_id, 'name' => FlespiDevices::name($device), 'device_id' => $device->device_id] : null,
                'vehicle'            => $vehicle ? ['uuid' => $vehicle->uuid, 'public_id' => $vehicle->public_id, 'name' => FlespiDevices::vehicleName($vehicle)] : null,
            ];
        });
    }

    /**
     * Names and ranks events with the company's rules (`flespi.event_settings`): a rule whose
     * matcher equals the event's property gives its severity (the last match wins) and its
     * aliases, whose values replace the code as the event's name.
     */
    public function transformEventsUsingSettings(array $eventSettings, Collection $events): Collection
    {
        return $events->map(function ($event) use ($eventSettings) {
            $payload         = (array) ($event->payload ?? []);
            $event->event    = $event->code;
            $event->severity = 0;
            $event->configs  = array_values(array_filter($eventSettings, function ($eventConfig) use ($payload) {
                $matcher = data_get($eventConfig, 'matcher');
                if (!is_array($matcher) || !data_get($matcher, 'key')) {
                    return false;
                }

                return Utils::getFlespiEventPropertyAsString($payload, data_get($matcher, 'key')) === (string) data_get($matcher, 'value');
            }));

            if (!empty($event->configs) && $lastEventConfig = Arr::last($event->configs)) {
                $event->severity = (int) data_get($lastEventConfig, 'severity', 0);
            }

            $eventValues        = [];
            $transformedPayload = $payload;
            foreach ($event->configs as $eventConfig) {
                foreach ((array) data_get($eventConfig, 'aliases', []) as $alias) {
                    $aliasProperty = data_get($alias, 'property');
                    $aliasValue    = data_get($alias, 'value');

                    if ($aliasValue) {
                        $eventValues[] = $aliasValue;
                    }

                    if ($aliasProperty) {
                        $transformedPayload[$aliasProperty] = $aliasValue;
                    }
                }
            }
            $event->transformedPayload = $transformedPayload;

            if ($eventValues) {
                $event->event = implode(', ', $eventValues);
            }

            return $event;
        });
    }

    /**
     * Resolves alarms of the company, with an optional note kept on each.
     */
    public function resolveEvents(Request $request)
    {
        $events  = array_filter((array) $request->input('events', []), 'is_string');
        $comment = $request->input('comment');

        if (empty($events)) {
            return response()->error('Choose the alarms to resolve.');
        }

        $result = $this->openEvents()->whereIn('uuid', $events)->update([
            'resolved_at' => now(),
            'comment'     => is_string($comment) ? mb_substr($comment, 0, 2000) : null,
        ]);

        return response()->json(['result' => $result]);
    }

    /**
     * The codes the company's open alarms have, for the Code filter.
     */
    public function getFilterableEventCodes()
    {
        return response()->json($this->openEvents()->whereNotNull('code')->distinct()->orderBy('code')->pluck('code')->values());
    }

    /**
     * The vehicles the company's open alarms came from, for the Vehicle filter.
     */
    public function getFilterableEventsVehicle()
    {
        $deviceUuids = $this->openEvents()->distinct()->pluck('device_uuid');
        $devices     = FlespiDevices::query()->whereIn('uuid', $deviceUuids)->get();

        return response()->json($devices->map(fn ($device) => FlespiDevices::vehicle($device))->filter()->unique('uuid')->map(fn ($vehicle) => [
            'uuid'      => $vehicle->uuid,
            'public_id' => $vehicle->public_id,
            'name'      => FlespiDevices::vehicleName($vehicle),
        ])->values());
    }

    /**
     * The message properties the company's flespi devices have sent, for the rule editor.
     * Read from the latest messages only: a payload holds every property its device sends.
     */
    public function getAllEventProperties()
    {
        if (!session('company')) {
            return response()->error('No company context provided');
        }

        $keys = DeviceEvent::where('company_uuid', session('company'))
            ->where('provider', FlespiDevices::PROVIDER)
            ->latest()
            ->limit(500)
            ->pluck('payload')
            ->flatMap(fn ($payload) => is_array($payload) ? array_keys($payload) : [])
            ->unique()
            ->sort()
            ->values();

        return response()->json($keys);
    }

    /** The company's flespi events nobody has resolved yet. */
    protected function openEvents(): Builder
    {
        return DeviceEvent::query()
            ->where('company_uuid', session('company'))
            ->where('provider', FlespiDevices::PROVIDER)
            ->whereNull('resolved_at');
    }
}
