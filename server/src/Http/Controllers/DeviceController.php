<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Traits\AuthorizesMethods;
use Fleetbase\Flespi\Adapters\Device;
use Fleetbase\Flespi\Resources\Command;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    use AuthorizesMethods;

    public function __construct()
    {
        $this->authorizeMethods([
            'create'               => 'create device',
            'list'                 => ['list device', 'view device'],
            'get'                  => 'view device',
            'update'               => 'update device',
            'delete'               => 'delete device',
            'messages'             => 'view device',
            'commands'             => 'view device',
            'commandsByDeviceType' => 'view device',
            'sendCommand'          => 'update device',
            'configuredCommands'   => ['view device', 'update device'],
        ]);
    }

    public function create(Request $request)
    {
        $data = $request->all();

        try {
            $device = Device::create($data);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function list()
    {
        try {
            $devices = Device::all();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($devices);
    }

    public function get(string $id)
    {
        try {
            $device = Device::getById($id);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function update(string $id, Request $request)
    {
        $data = $request->all();

        try {
            $device = Device::update($id, $data);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function delete(string $id)
    {
        try {
            $device = Device::delete($id);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($device);
    }

    public function messages(string $id)
    {
        try {
            $messages = Device::messages($id);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($messages);
    }

    public function commands(string $id, Request $request)
    {
        try {
            $device = Device::getById($id);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        try {
            $commands = Device::commands($device->getAttribute('device_type_id'));
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($commands);
    }

    public function commandsByDeviceType(string $deviceTypeId)
    {
        try {
            $commands = Device::commands($deviceTypeId);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($commands);
    }

    /**
     * The commands set up in Settings › Flespi, for one flespi device when `device_id` is given:
     * what a dispatcher can send without access to the settings themselves.
     */
    public function configuredCommands(Request $request)
    {
        $deviceId = $request->input('device_id');
        $commands = Setting::lookupCompany('flespi.device_commands', []);
        $commands = collect(is_array($commands) ? $commands : [])
            ->filter(fn ($command) => is_array($command) && !empty($command['name']))
            ->when($deviceId !== null && $deviceId !== '', fn ($commands) => $commands->filter(fn ($command) => (string) data_get($command, 'device_id') === (string) $deviceId))
            ->map(fn ($command) => [
                'name'      => $command['name'],
                'device_id' => data_get($command, 'device_id'),
                'payload'   => data_get($command, 'payload'),
                'wait_ack'  => (bool) data_get($command, 'wait_ack', false),
            ])
            ->values();

        return response()->json($commands);
    }

    public function sendCommand(string $id, Request $request)
    {
        $deviceId          = $request->input('device_id');
        $commandName       = $request->input('command_name');
        $commandProperties = $request->input('command_properties');

        try {
            $response = Command::execute($deviceId, $commandName, $commandProperties);
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($response);
    }
}
