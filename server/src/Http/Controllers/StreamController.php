<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Models\DeviceEvent;
use Fleetbase\FleetOps\Models\Position;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\FlespiEventHandler;
use Fleetbase\Flespi\Support\FlespiConnection;
use Fleetbase\Flespi\Support\FlespiDevices;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\LaravelMysqlSpatial\Types\Point;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class StreamController extends Controller
{
    public function getPrimaryStream()
    {
        try {
            $stream = Stream::getPrimaryStream();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($stream);
    }

    /**
     * The flespi stream posts batches of device messages here. Each message is kept as a device
     * event of every company that has the flespi device (Fleet-Ops `devices`, provider `flespi`),
     * moves the vehicle the device is attached to, and raises the notifications that apply.
     */
    public function receiver(Request $request)
    {
        $messages = $request->json()->all() ?: $request->except('key');
        $key      = (string) $request->query('key', '');
        $received = 0;

        foreach (is_array($messages) ? $messages : [] as $message) {
            if (!is_array($message)) {
                continue;
            }

            $flespiDeviceId = Utils::getFlespiEventProperty($message, 'device.id');
            foreach (FlespiDevices::forFlespiId($flespiDeviceId) as $device) {
                // An organization with a stream key keeps only what its own stream sends.
                $companyKey = FlespiConnection::receiverKey($device->company_uuid);
                if ($companyKey && !hash_equals($companyKey, $key)) {
                    continue;
                }

                if ($this->receive($message, $device)) {
                    $received++;
                }
            }
        }

        if (app()->environment(['development'])) {
            Log::info('From Flespi: ' . print_r($messages, true));
        }

        return response()->json(['received' => $received]);
    }

    /**
     * Keeps one message for one company's device.
     */
    protected function receive(array $message, Device $device): bool
    {
        $companyUuid = $device->company_uuid;
        session(['company' => $companyUuid]);

        $code = Utils::getFlespiEventProperty($message, 'report.code');

        // Codes the company keeps; an empty list keeps every message.
        $filteredEvents = Setting::lookupCompany('flespi.filtered_events', []);
        if (is_array($filteredEvents) && !empty($filteredEvents) && !in_array((string) $code, array_map('strval', $filteredEvents), true)) {
            return false;
        }

        $latitude   = Utils::getFlespiEventProperty($message, 'position.latitude');
        $longitude  = Utils::getFlespiEventProperty($message, 'position.longitude');
        $speed      = Utils::getFlespiEventProperty($message, 'position.speed', 0);
        $heading    = Utils::getFlespiEventProperty($message, 'position.direction');
        $altitude   = Utils::getFlespiEventProperty($message, 'position.altitude');
        $ignition   = Utils::getFlespiEventProperty($message, 'engine.ignition.status') === true;
        $timestamp  = Utils::getFlespiEventProperty($message, 'timestamp');
        $hasPoint   = is_numeric($latitude) && is_numeric($longitude);
        $location   = $hasPoint ? new Point((float) $latitude, (float) $longitude) : new Point(0, 0);
        $occurredAt = is_numeric($timestamp) ? Carbon::createFromTimestamp((float) $timestamp) : now();

        DeviceEvent::create([
            'company_uuid' => $companyUuid,
            'device_uuid'  => $device->uuid,
            'payload'      => $message,
            'meta'         => [],
            'location'     => $location,
            'event_type'   => $code !== null ? (string) $code : 'telemetry_update',
            'ident'        => Utils::getFlespiEventProperty($message, 'ident'),
            'protocol'     => Utils::getFlespiEventProperty($message, 'protocol.id'),
            'provider'     => FlespiDevices::PROVIDER,
            'mileage'      => Utils::getFlespiEventProperty($message, 'vehicle.mileage'),
            'state'        => Utils::getFlespiEventProperty($message, 'vehicle.state'),
            'code'         => $code,
            'reason'       => Utils::getFlespiEventProperty($message, 'report.reason'),
            'occurred_at'  => $occurredAt,
        ]);

        $device->update(array_filter([
            'data'           => $message,
            'online'         => $ignition ? 1 : 0,
            'last_online_at' => now(),
            'last_position'  => $hasPoint ? $location : null,
        ], fn ($value) => $value !== null));

        $vehicle = FlespiDevices::vehicle($device);
        if ($vehicle) {
            $vehicle->update(array_filter([
                'online'   => $ignition ? 1 : 0,
                'speed'    => is_numeric($speed) ? $speed : null,
                'heading'  => $heading,
                'altitude' => $altitude,
                'location' => $hasPoint ? $location : null,
            ], fn ($value) => $value !== null));

            if ($hasPoint) {
                Position::create([
                    'company_uuid' => $companyUuid,
                    'subject_uuid' => $vehicle->uuid,
                    'subject_type' => get_class($vehicle),
                    'speed'        => $speed,
                    'heading'      => $heading,
                    'coordinates'  => $location,
                    'altitude'     => $altitude,
                ]);
            }
        }

        FlespiEventHandler::handle($message, $device);

        return true;
    }
}
