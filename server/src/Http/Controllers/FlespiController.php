<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\Position;
use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\FleetOps\Support\Utils;
use Fleetbase\Flespi\Adapters\Device;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Flespi\Support\FlespiIntegration;
use Illuminate\Http\Request;
use Grimzy\LaravelMysqlSpatial\Types\Point;

class FlespiController extends Controller
{
    public function welcome()
    {
        return response()->json(
            [
                'message' => 'Flespi Integration API',
                'version' => config('flespi.api.version'),
            ]
        );
    }

    public function test()
    {
        dd(Stream::assignDevice('5333480'));
    }

    /**
     * Create a new device.
     *
     * @param \Illuminate\Http\Request $request the HTTP request containing device data
     *
     * @return \Illuminate\Http\JsonResponse the JSON response with the result or error information
     */
    public function createDevice(Request $request)
    {
        $data = $request->all();

        try {
            $device = Device::create($data);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    /**
     * Retrieve information about all devices.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllDevices()
    {
        try {
            $devices = Device::all();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($devices);
    }

    /**
     * Retrieve information about a device by its ID.
     *
     * @param string $id the unique identifier of the device
     *
     * @return \Illuminate\Http\JsonResponse the JSON response with the device information or error details
     */
    public function getDeviceById(string $id)
    {
        $response = FlespiIntegration::getDeviceById($id);

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }

    /**
     * Retrieve messages for a device by its ID.
     *
     * @param string $id The unique identifier of the device.
     *
     * @return \Illuminate\Http\JsonResponse The JSON response with the device's messages or error details.
     */
    public function getMessagesDevice(string $id)
    {
        $response = FlespiIntegration::getMessagesById($id);

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }

    /**
     * Update information about a device by its ID.
     *
     * @param \Illuminate\Http\Request $request the HTTP request containing device data to update
     * @param string                   $id      the unique identifier of the device to update
     *
     * @return \Illuminate\Http\JsonResponse the JSON response with the result or error information
     */
    public function updateDevice(Request $request, string $id)
    {
        $response = FlespiIntegration::updateDeviceById($request->all(), $id);

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }

    /**
     * Delete a device by its ID.
     *
     * @param string $id the unique identifier of the device to delete
     *
     * @return \Illuminate\Http\JsonResponse the JSON response with the result or error information
     */
    public function deleteDevice(string $id)
    {
        $response = FlespiIntegration::deleteDeviceById($id);

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }

    /**
     * Update data for a device based on its unique identifier.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request.
     *
     * @return \Illuminate\Http\JsonResponse The JSON response indicating success or error.
     */
    public function updateData(Request $request)
    {
        $idArray = [
            "updateLocation" => [2257],
            "updateIgnition" => [2257]
        ];

        $data = $request->all();
        $deviceData = collect($data)->first(function ($item) {
            return isset($item['device.id']);
        });

        if (!$deviceData) {
            return response()->json([], 400);
        }

        $deviceId = $deviceData['device.id'];
        $deviceTypeId = $deviceData['device.type.id'];
        $latitude = $deviceData['position.latitude'];
        $longitude = $deviceData['position.longitude'];
        $speed = isset($deviceData['position.speed']) ? strval($deviceData['position.speed']) : null;
        $online = $deviceData['engine.ignition.status'] === true ? 1 : 0;
        $heading = $deviceData['position.direction'];
        $altitude = $deviceData['position.altitude'];

        VehicleDevice::where('device_id', $deviceId)->update(['data' => $deviceData, 'online' => $online]);

        $vehicleUuid = VehicleDevice::select(['vehicle_uuid'])->where('device_id', $deviceId)->first();
        if ($vehicleUuid) {
            $vehicle = Vehicle::where('uuid', $vehicleUuid['vehicle_uuid'])->first();

            $vehicleData = [];

            if (in_array($deviceTypeId, $idArray["updateIgnition"])) {
                $vehicleData['online'] = $online;
            }

            if (in_array($deviceTypeId, $idArray["updateLocation"])) {
                $vehicleData['speed'] = $speed;
                $vehicleData['heading'] = strval($heading);
                $vehicleData['altitude'] = strval($altitude);
                $vehicleData['location'] = new Point($latitude, $longitude);

                $positionData = [
                    'subject_uuid' => $vehicleUuid['vehicle_uuid'],
                    'speed' => $speed,
                    'heading' => strval($heading),
                    'subject_type' => Utils::getModelClassName($vehicle),
                    'coordinates' => new Point($latitude, $longitude),
                ];

                Position::create($positionData);
            }
            if (!empty($vehicleData)) {
                Vehicle::where('uuid', $vehicleUuid['vehicle_uuid'])->update($vehicleData);
            }
        }

        return response()->json([], 200);
    }

    public function sendCommand(Request $request)
    {
        $response = FlespiIntegration::sendCommand($request->all());

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }

    public function getAllCommandsByDeviceType(Request $request)
    {
        $response = FlespiIntegration::getAllCommandsByDeviceType($request->all());

        if (isset($response['error'])) {
            return response()->json($response, 500);
        } else {
            return response()->json(json_decode($response), 200);
        }
    }
}
