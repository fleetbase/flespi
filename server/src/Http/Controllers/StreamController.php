<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\Position;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\FleetOps\Models\VehicleDeviceEvent;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\FlespiEventHandler;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\LaravelMysqlSpatial\Types\Point;
use Fleetbase\Models\Setting;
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
            $deviceId = Utils::getFlespiEventProperty($event, 'device.id');
            $code     = Utils::getFlespiEventProperty($event, 'report.code');

            // if no device id then we can't update
            if (!$deviceId) {
                continue;
            }

            // Get first record of the vehicle device in the system
            $vehicleDevice = VehicleDevice::where('device_id', $deviceId)->with(['vehicle'])->first();

            // Get company uuid
            $companyId = data_get($vehicleDevice, 'vehicle.company_uuid');
            if ($companyId) {
                session(['company' => $companyId]);
            } else {
                continue;
            }

            // Get filtered events
            $filteredEvents = Setting::lookupCompany('flespi.filtered_events', []);

            // If this event is not included in the filtered events then don't log it
            if (!empty($filteredEvents) && !in_array($code, $filteredEvents)) {
                continue;
            }

            // get critical parameters from the telematics
            // $deviceTypeId = Utils::getFlespiEventProperty($event, 'device.type.id');
            $latitude  = Utils::getFlespiEventProperty($event, 'position.latitude');
            $longitude = Utils::getFlespiEventProperty($event, 'position.longitude');
            $speed     = Utils::getFlespiEventProperty($event, 'position.speed', '0');
            $online    = Utils::getFlespiEventProperty($event, 'engine.ignition.status') === true ? 1 : 0;
            $heading   = Utils::getFlespiEventProperty($event, 'position.direction');
            $altitude  = Utils::getFlespiEventProperty($event, 'position.altitude');
            $mileage   = Utils::getFlespiEventProperty($event, 'vehicle.mileage');
            $ident     = Utils::getFlespiEventProperty($event, 'ident');
            $protocol  = Utils::getFlespiEventProperty($event, 'protocol.id');
            $state     = Utils::getFlespiEventProperty($event, 'vehicle.state');
            $reason    = Utils::getFlespiEventProperty($event, 'report.reason');

            // Create the location point if latitude and longitude exists
            $location = new Point(0, 0);

            if ($latitude && $longitude) {
                $location = new Point($latitude, $longitude);
            }

            // Get each record of the vehicle device in the system
            $vehicleDevices = VehicleDevice::where('device_id', $deviceId)->with(['vehicle'])->get();

            // Update for each vehicle device registered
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

                // Create the vehicle device event
                VehicleDeviceEvent::create([
                    'vehicle_device_uuid' => $vehicleDevice->uuid,
                    'payload'             => $event,
                    'meta'                => [],
                    'location'            => $location,
                    'ident'               => $ident,
                    'protocol'            => $protocol,
                    'provider'            => 'flespi',
                    'mileage'             => $mileage,
                    'state'               => $state,
                    'code'                => $code,
                    'reason'              => $reason,
                ]);

                // Update the vehicle device with relevant
                $vehicleDevice->update(['data' => $event, 'online' => $online]);

                // Next update vehicle with device data
                if ($vehicleDevice->vehicle) {
                    $vehicleDevice->vehicle->update([
                        'online'   => $online,
                        'heading'  => $heading,
                        'altitude' => $altitude,
                        'location' => $location,
                    ]);

                    // If we have a valid locattion (latitude, longitude) we need to create a position record
                    if ($latitude && $longitude) {
                        Position::create([
                            'company_uuid' => $vehicleDevice->vehicle->company_uuid,
                            'subject_uuid' => $vehicleDevice->vehicle_uuid,
                            'subject_type' => Utils::getModelClassName($vehicleDevice->vehicle),
                            'speed'        => $speed,
                            'heading'      => $heading,
                            'coordinates'  => $location,
                            'altitude'     => $altitude,
                        ]);
                    }
                }

                // Trigger event notifications if applicable
                FlespiEventHandler::handle($event, $vehicleDevice);
            }
        }

        // Only log if development environment
        if (app()->environment(['development'])) {
            Log::info('From Flespi: ' . print_r($events, true));
        }

        return response()->json($events);
    }
}
