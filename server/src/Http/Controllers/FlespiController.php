<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Traits\AuthorizesMethods;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

class FlespiController extends Controller
{
    use AuthorizesMethods;

    public function __construct()
    {
        $this->authorizeMethods([
            'getSettings'           => ['view telematics-settings', 'update telematics-settings'],
            'saveSettings'          => 'update telematics-settings',
            'resetPrimaryStreamUrl' => 'update telematics-settings',
        ]);
    }

    /**
     * What the console may know of the company's flespi token: whether one is set and its last
     * four characters. The token itself never leaves the server.
     */
    public static function accessTokenState($accessToken): array
    {
        $accessToken = is_string($accessToken) ? trim($accessToken) : '';

        return [
            'accessTokenSet'  => $accessToken !== '',
            'accessTokenHint' => $accessToken !== '' ? substr($accessToken, -4) : null,
        ];
    }

    /**
     * Saves the token the request gives. A request without one, or with an empty one, keeps
     * the saved token, unless it asks to clear it with `clearAccessToken`.
     */
    protected function saveAccessToken(Request $request): ?string
    {
        $accessToken = $request->input('accessToken');

        if ($request->boolean('clearAccessToken')) {
            Setting::configureCompany('flespi.access_token', null);

            return null;
        }

        if (is_string($accessToken) && trim($accessToken) !== '') {
            Setting::configureCompany('flespi.access_token', trim($accessToken));
        }

        return Setting::lookupCompany('flespi.access_token');
    }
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
            ...static::accessTokenState($accessToken),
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
        $eventSettings     = $request->inputArray('eventSettings');
        $deviceCommands    = $request->inputArray('deviceCommands');
        $filteredEvents    = $request->inputArray('filteredEvents');
        $primaryStream     = null;
        $error             = null;

        // Save stream name
        Setting::configureCompany('flespi.primary_stream', $streamName);

        // Save access token
        $accessToken = $this->saveAccessToken($request);

        // Update steam data
        if ($accessToken) {
            try {
                $primaryStream = Stream::getPrimaryStream();
                $primaryStream?->update([
                    'configuration' => [
                        'uri' => $streamUrl,
                    ],
                ]);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        // save event settings
        Setting::configureCompany('flespi.event_settings', $eventSettings);

        // save filtered events settings
        Setting::configureCompany('flespi.filtered_events', $filteredEvents);

        // save events devices
        Setting::configureCompany('flespi.device_commands', $deviceCommands);

        return response()->json([
            ...static::accessTokenState($accessToken),
            'streamName'       => $streamName,
            'streamUrl'        => $streamUrl,
            'stream'           => $primaryStream,
            'eventSettings'    => $eventSettings,
            'filteredEvents'   => $filteredEvents,
            'deviceCommands'   => $deviceCommands,
            'error'            => $error,
        ]);
    }

    /**
     * Resets the primary stream URL to a default API endpoint and updates the stream configuration.
     *
     * This function handles the request to reset the primary streaming service URL and update the related settings in the application.
     * It reads the stream name and access token from the incoming request, updates these values in the application settings, and attempts
     * to update the stream configuration to the default URL. If successful, it returns the new stream URL in the response.
     *
     * @param Request $request the incoming request instance containing the streamName and accessToken
     *
     * @return \Illuminate\Http\JsonResponse returns a JSON response containing the updated stream URL
     *
     * @throws \Throwable throws an exception if there is an error fetching the primary stream details
     *
     * @example
     * POST /reset-primary-stream
     * Body:
     * {
     *     "streamName": "NewStreamName",
     *     "accessToken": "access_token_here"
     * }
     *
     * Success Response:
     * {
     *     "streamUrl": "https://api.fleetbase.io/flespi/int/v1/streams/receiver"
     * }
     *
     * @remarks
     * The function uses default values from configuration if no stream name is provided in the request.
     * It expects the 'streamName' to be configurable via 'flespi.primary_stream' and 'accessToken' via 'flespi.access_token'.
     * Both settings are updated regardless of whether the actual stream configuration is successfully updated.
     */
    public function resetPrimaryStreamUrl(Request $request)
    {
        $defaultStreamUrl  = Utils::apiUrl('flespi/int/v1/streams/receiver');
        $streamName        = $request->input('streamName', config('flespi.primary_stream', Stream::PRIMARY_STREAM));
        $error             = null;

        // Save stream name
        Setting::configureCompany('flespi.primary_stream', $streamName);

        // Save access token
        $accessToken = $this->saveAccessToken($request);

        // Update steam data
        if ($accessToken) {
            try {
                Stream::getPrimaryStream()?->update([
                    'configuration' => [
                        'uri' => $defaultStreamUrl,
                    ],
                ]);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return response()->json([
            'streamUrl' => $defaultStreamUrl,
            'error'     => $error,
        ]);
    }
}
