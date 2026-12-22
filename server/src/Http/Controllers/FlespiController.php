<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\FleetOps\Support\Authorization;
use Fleetbase\FleetOps\Traits\AuthorizesMethods;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\Support\FlespiConnection;
use Fleetbase\Http\Controllers\Controller;
use Fleetbase\Models\Setting;
use Illuminate\Http\Request;

/**
 * Settings › Flespi. The flespi account is one of Fleet-Ops' own flespi connections
 * (Connectivity › Telematics); the extension adds the stream, event rules, the events to keep and
 * device commands on top of it.
 */
class FlespiController extends Controller
{
    use AuthorizesMethods;

    public function __construct()
    {
        $this->authorizeMethods([
            'getSettings'           => ['view telematics-settings', 'update telematics-settings'],
            'saveSettings'          => 'update telematics-settings',
            'resetPrimaryStreamUrl' => 'update telematics-settings',
            'moveLegacyToken'       => 'update telematics-settings',
        ]);
    }

    /**
     * Provides a welcome message along with the API version for the Flespi Integration API.
     */
    public function welcome()
    {
        return response()->json([
            'message' => 'Flespi Integration API',
            'version' => config('flespi.api.version'),
        ]);
    }

    /** What the console may know of a connection: never its credentials. */
    public static function presentConnection(?Telematic $telematic): ?array
    {
        if (!$telematic) {
            return null;
        }

        return [
            'uuid'      => $telematic->uuid,
            'public_id' => $telematic->public_id,
            'name'      => $telematic->name ?: 'flespi',
            'status'    => $telematic->status,
            'has_token' => FlespiConnection::tokenOf($telematic) !== null,
        ];
    }

    /** The settings as Settings › Flespi shows them. */
    protected function settingsPayload(?string $error = null, $stream = null, bool $streamLoaded = false): array
    {
        $legacyToken = FlespiConnection::legacyToken();
        $telematic   = FlespiConnection::telematic();

        if (!$streamLoaded && FlespiConnection::token()) {
            try {
                $stream = Stream::getPrimaryStream();
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $streamUrl = data_get($stream, 'configuration.uri');

        return [
            'connection'      => static::presentConnection($telematic),
            'connections'     => FlespiConnection::connections()->map(fn ($connection) => static::presentConnection($connection))->values(),
            'legacyTokenSet'  => $legacyToken !== null,
            'legacyTokenHint' => $legacyToken ? substr($legacyToken, -4) : null,
            'streamName'      => Setting::lookupCompany('flespi.primary_stream', config('flespi.primary_stream', Stream::PRIMARY_STREAM)),
            'streamUrl'       => $streamUrl,
            'streamFound'     => $stream !== null,
            'streamSecured'   => FlespiConnection::isSecured($streamUrl),
            'eventSettings'   => Setting::lookupCompany('flespi.event_settings', []),
            'filteredEvents'  => Setting::lookupCompany('flespi.filtered_events', []),
            'deviceCommands'  => Setting::lookupCompany('flespi.device_commands', []),
            'error'           => $error,
        ];
    }

    public function getSettings()
    {
        return response()->json($this->settingsPayload());
    }

    /**
     * Saves the connection (`telematic`, the uuid of one of the organization's flespi connections,
     * or null), the stream name and URL, the event rules, the events to keep and the commands.
     */
    public function saveSettings(Request $request)
    {
        if ($request->has('telematic')) {
            $uuid = $request->input('telematic');
            if ($uuid) {
                $telematic = FlespiConnection::connections()->firstWhere('uuid', $uuid);
                if (!$telematic) {
                    return response()->error('Choose one of this organization\'s flespi connections.');
                }
            }
            Setting::configureCompany(FlespiConnection::KEY_TELEMATIC, $uuid ?: null);
        }

        $streamName = trim((string) $request->input('streamName', '')) ?: config('flespi.primary_stream', Stream::PRIMARY_STREAM);
        Setting::configureCompany('flespi.primary_stream', $streamName);
        Setting::configureCompany('flespi.event_settings', $request->inputArray('eventSettings'));
        Setting::configureCompany('flespi.filtered_events', $request->inputArray('filteredEvents'));
        Setting::configureCompany('flespi.device_commands', $request->inputArray('deviceCommands'));

        $error  = null;
        $stream = null;
        if (FlespiConnection::token()) {
            try {
                $stream    = Stream::getPrimaryStream();
                $streamUrl = trim((string) $request->input('streamUrl', ''));
                if ($stream && $streamUrl !== '' && $streamUrl !== data_get($stream, 'configuration.uri')) {
                    $stream->update(['configuration' => ['uri' => $streamUrl]]);
                    $stream = Stream::getPrimaryStream();
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return response()->json($this->settingsPayload($error, $stream, true));
    }

    /**
     * Points the stream at this console's receiver, with the organization's key, so the receiver
     * keeps only what this stream sends.
     */
    public function resetPrimaryStreamUrl(Request $request)
    {
        $streamName = trim((string) $request->input('streamName', ''));
        if ($streamName !== '') {
            Setting::configureCompany('flespi.primary_stream', $streamName);
        }

        $error  = null;
        $stream = null;
        try {
            $stream = Stream::getPrimaryStream();
            if (!$stream) {
                return response()->error('No flespi stream named ' . Setting::lookupCompany('flespi.primary_stream', Stream::PRIMARY_STREAM) . ' was found.');
            }
            $stream->update(['configuration' => ['uri' => FlespiConnection::receiverUrl()]]);
            $stream = Stream::getPrimaryStream();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return response()->json($this->settingsPayload($error, $stream, true));
    }

    /**
     * Moves a token an earlier version of the extension saved into a Fleet-Ops flespi connection,
     * chooses that connection, and forgets the token.
     */
    public function moveLegacyToken(Request $request)
    {
        Authorization::authorize('create telematic');

        $token = FlespiConnection::legacyToken();
        if (!$token) {
            return response()->error('There is no earlier flespi token to move.');
        }

        $name      = trim((string) $request->input('name', '')) ?: 'flespi';
        $telematic = Telematic::create([
            'company_uuid' => session('company'),
            'name'         => mb_substr($name, 0, 120),
            'provider'     => FlespiConnection::PROVIDER,
            'credentials'  => ['token' => $token],
            'status'       => 'initialized',
        ]);

        Setting::configureCompany(FlespiConnection::KEY_TELEMATIC, $telematic->uuid);
        Setting::configureCompany(FlespiConnection::KEY_LEGACY, null);

        return response()->json($this->settingsPayload());
    }
}
