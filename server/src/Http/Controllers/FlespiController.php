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

    public function getSettings()
    {
        $streamUrl = null;

        try {
            $stream = Stream::getPrimaryStream();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        $streamUrl = data_get($stream, 'configuration.uri');

        return response()->json([
            'streamUrl' => $streamUrl,
            'stream' => $stream
        ]);
    }
    public function saveSettings(Request $request)
    {
        $streamUrl = $request->input('streamUrl');
        $primaryStream = Stream::getPrimaryStream();

        if ($primaryStream) {
            $primaryStream->update([
                'configuration' => [
                    'uri' => $streamUrl
                ]
            ]);
        }

        return response()->json([
            'streamUrl' => $streamUrl,
            'stream' => $primaryStream
        ]);
    }
}
