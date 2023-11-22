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
use Fleetbase\Models\Setting;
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

        // get events settings
        $eventSettings = Setting::lookup('flespi.event_settings', []);

        // get filtered events settings
        $filteredEvents = Setting::lookup('flespi.filtered_events', []);
        Utils::sqlDump($filteredEvents);
        return response()->json([
            'streamUrl' => $streamUrl,
            'stream' => $stream,
            'eventSettings' => $eventSettings,
            'filteredEvents' => $filteredEvents
        ]);
  
    }

    public function saveSettings(Request $request)
    {
        $streamUrl = $request->input('streamUrl');
        $eventSettings = $request->array('eventSettings');
        $filteredEvents = $request->array('filteredEvents');
        $primaryStream = Stream::getPrimaryStream();

        if ($primaryStream) {
            $primaryStream->update([
                'configuration' => [
                    'uri' => $streamUrl
                ]
            ]);
        }

        // save event settings
        Setting::configure('flespi.event_settings', $eventSettings);

        // save filtered events settings
        Setting::configure('flespi.filtered_events', $filteredEvents);

        return response()->json([
            'streamUrl' => $streamUrl,
            'stream' => $primaryStream,
            'eventSettings' => $eventSettings,
            'filteredEvents' => $filteredEvents
        ]);


    }
}
