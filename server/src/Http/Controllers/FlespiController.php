<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

class FlespiController extends Controller
{
    /**
     * Provides a welcome message along with the API version for the Flespi Integration API.
     *
     * @return \Illuminate\Http\JsonResponse returns a JSON response containing the welcome message and API version
     */
    public function welcome()
    {
        return response()->json(
            [
                'message' => 'Flespi Integration API',
                'version' => config('flespi.api.version'),
            ]
        );
    }

    /**
     * Retrieves various settings related to the Flespi integration including access token, stream URL, event settings,
     * filtered events, and device commands. It attempts to fetch these settings from a company-specific context.
     *
     * @return \Illuminate\Http\JsonResponse returns a JSON response containing all relevant Flespi settings and any error
     *                                       message if an exception was caught during the stream retrieval
     */
    public function getSettings()
    {
        $streamUrl  = Utils::apiUrl('flespi/int/v1/streams/receiver');
        $error      = null;
        $stream     = null;

        // get flespi access token
        $accessToken = Setting::lookupCompany('flespi.access_token');

        if ($accessToken) {
            try {
                $stream = Stream::getPrimaryStream();
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $streamUrl = data_get($stream, 'configuration.uri', $streamUrl);

        // Get stream name
        $streamName = Setting::lookupCompany('flespi.primary_stream', config('flespi.primary_stream', Stream::PRIMARY_STREAM));

        // get events settings
        $eventSettings = Setting::lookupCompany('flespi.event_settings', []);

        // get filtered events settings
        $filteredEvents = Setting::lookupCompany('flespi.filtered_events', []);

        // get event devices
        $deviceCommands = Setting::lookupCompany('flespi.device_commands', []);

        return response()->json([
            'accessToken'     => $accessToken,
            'streamName'      => $streamName,
            'streamUrl'       => $streamUrl,
            'stream'          => $stream,
            'eventSettings'   => $eventSettings,
            'filteredEvents'  => $filteredEvents,
            'deviceCommands'  => $deviceCommands,
            'error'           => $error,
        ]);
    }

    /**
     * Saves various Flespi settings such as stream URL, access token, event settings, filtered events,
     * and device commands. All settings are saved in a company-specific context and are derived from
     * the request input.
     *
     * @param Request $request the incoming request containing all the settings to be saved
     *
     * @return \Illuminate\Http\JsonResponse returns a JSON response containing the newly updated settings
     */
    public function saveSettings(Request $request)
    {
        $defaultStreamUrl  = Utils::apiUrl('flespi/int/v1/streams/receiver');
        $streamUrl         = $request->input('streamUrl', $defaultStreamUrl);
        $streamName        = $request->input('streamName', config('flespi.primary_stream', Stream::PRIMARY_STREAM));
        $accessToken       = $request->input('accessToken');
        $eventSettings     = $request->array('eventSettings');
        $deviceCommands    = $request->array('deviceCommands');
        $filteredEvents    = $request->array('filteredEvents');
        $primaryStream     = null;
        $error             = null;

        // Save stream name
        Setting::configureCompany('flespi.primary_stream', $streamName);

        // Save access token
        Setting::configureCompany('flespi.access_token', $accessToken);

        // Update steam data
        try {
            $primaryStream = Stream::getPrimaryStream();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        if ($primaryStream) {
            $primaryStream->update([
                'configuration' => [
                    'uri' => $streamUrl,
                ],
            ]);
        }

        // save event settings
        Setting::configureCompany('flespi.event_settings', $eventSettings);

        // save filtered events settings
        Setting::configureCompany('flespi.filtered_events', $filteredEvents);

        // save events devices
        Setting::configureCompany('flespi.device_commands', $deviceCommands);

        return response()->json([
            'accessToken'      => $accessToken,
            'streamName'       => $streamName,
            'streamUrl'        => $streamUrl,
            'stream'           => $primaryStream,
            'eventSettings'    => $eventSettings,
            'filteredEvents'   => $filteredEvents,
            'deviceCommands'   => $deviceCommands,
            'error'            => $error,
        ]);
    }
}
