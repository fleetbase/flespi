<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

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

        // get event devices
        $deviceCommands = Setting::lookup('flespi.device_commands', []);

        return response()->json([
            'streamUrl'      => $streamUrl,
            'stream'         => $stream,
            'eventSettings'  => $eventSettings,
            'filteredEvents' => $filteredEvents,
            'deviceCommands' => $deviceCommands,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $streamUrl       = $request->input('streamUrl');
        $eventSettings   = $request->array('eventSettings');
        $deviceCommands  = $request->array('deviceCommands');
        $filteredEvents  = $request->array('filteredEvents');
        $primaryStream   = Stream::getPrimaryStream();

        if ($primaryStream) {
            $primaryStream->update([
                'configuration' => [
                    'uri' => $streamUrl,
                ],
            ]);
        }

        // save event settings
        Setting::configure('flespi.event_settings', $eventSettings);

        // save filtered events settings
        Setting::configure('flespi.filtered_events', $filteredEvents);

        // save events devices
        Setting::configure('flespi.device_commands', $deviceCommands);

        return response()->json([
            'streamUrl'      => $streamUrl,
            'stream'         => $primaryStream,
            'eventSettings'  => $eventSettings,
            'filteredEvents' => $filteredEvents,
            'deviceCommands' => $deviceCommands,
        ]);
    }
}
