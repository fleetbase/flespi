<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\Position;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\FleetOps\Support\Utils;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Http\Controllers\Controller;
use Grimzy\LaravelMysqlSpatial\Types\Point;
use Illuminate\Http\Request;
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

    public function receiver(Request $request)
    {
        // Get incoming stream events
        $events = $request->all();

        // Iterate stream events
        foreach ($events as $event) {
            // get the device id the event is for
            $deviceId = isset($event['device.id']) ? $event['device.id'] : null;

            // if no device id then we can't update
            if (!$deviceId) {
                continue;
            }

            // get critical parameters from the telematics
            $deviceTypeId = $event['device.type.id'];
            $latitude = $event['position.latitude'];
            $longitude = $event['position.longitude'];
            $speed =  (string) $event['position.speed'] ?? 0;
            $online = isset($event['engine.ignition.status']) && $event['engine.ignition.status'] === true ? 1 : 0;
            $heading = (string) $event['position.direction'];
            $altitude = (string) $event['position.altitude'];
            $mileage = (string) $event['vehicle.mileage'];
            $ident = $event['ident'];
            $protocol = $event['protocol.id'];
            $state = $event['vehicle.state'];
            $code = $event['report.code'];
            $reason = $event['report.reason'];

            // create the location point if latitude and longitude exists
            $location = new Point(0, 0);

            if ($latitude && $longitude) {
                $location = new Point($latitude, $longitude);
            }

            // get each record of the vehicle device in the system
            $vehicleDevices = VehicleDevice::where('device_id', $deviceId)->with(['vehicle'])->get();

            // update for each vehicle device registered
            foreach ($vehicleDevices as $vehicleDevice) {
                // Get company uuid
                $companyId = data_get($vehicleDevice, 'vehicle.company_uuid');

                // Set company session
                if ($companyId) {
                    session(['company' => $companyId]);
                } else {
                    // no company to set data for then skip
                    continue;
                }

                // create the vehicle device event
                VehicleDeviceEvent::create([
                    'vehicle_device_uuid' => $vehicleDevice->uuid,
                    'payload' => $event,
                    'meta' => [],
                    'location' => $location,
                    'ident' => $ident,
                    'protocol' => $protocol,
                    'provider' => 'flespi',
                    'mileage' => $mileage,
                    'state' => $state,
                    'code' => $code,
                    'reason' => $reason
                ]);

                // update the vehicle device with relevant
                $vehicleDevice->update(['data' => $event, 'online' => $online]);

                // next update vehicle with device data
                if ($vehicleDevice->vehicle) {
                    $vehicleDevice->vehicle->update([
                        'online' => $online,
                        'heading' => $heading,
                        'altitude' => $altitude,
                        'location' => $location
                    ]);

                    // if we have a valid locattion (latitude, longitude) we need to create a position record
                    if ($latitude && $longitude) {
                        Position::create([
                            'company_uuid' => $vehicleDevice->vehicle->company_uuid,
                            'subject_uuid' => $vehicleDevice->vehicle_uuid,
                            'subject_type' => Utils::getModelClassName($vehicleDevice->vehicle),
                            'speed' => $speed,
                            'heading' => $heading,
                            'coordinates' => $location,
                            'altitude' => $altitude,
                        ]);
                    }
                }
            }
        }

        Log::info('From Flespi: ' . print_r($events, true));
        return response()->json($events);
    }
}
