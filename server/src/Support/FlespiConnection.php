<?php

namespace Fleetbase\Flespi\Support;

use Fleetbase\FleetOps\Models\Telematic;
use Fleetbase\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The flespi account an organization's Flespi extension works with: one of Fleet-Ops' own flespi
 * connections (Connectivity › Telematics), chosen in Settings › Flespi. Before a connection is
 * chosen, a token saved by an earlier version of the extension still works, until it is moved into
 * a Fleet-Ops connection.
 *
 * Also the key in the flespi stream's URL, which tells the receiver that a message comes from the
 * organization's own stream.
 */
class FlespiConnection
{
    public const PROVIDER       = 'flespi';
    public const KEY_TELEMATIC  = 'flespi.telematic_uuid';
    public const KEY_LEGACY     = 'flespi.access_token';
    public const KEY_RECEIVER   = 'flespi.receiver_key';
    public const RECEIVER_ROUTE = 'flespi/int/v1/streams/receiver';

    /** The organization's flespi connections in Fleet-Ops. */
    public static function connections(?string $companyUuid = null): Collection
    {
        $companyUuid ??= session('company');
        if (!$companyUuid) {
            return collect();
        }

        return Telematic::where('company_uuid', $companyUuid)->where('provider', static::PROVIDER)->orderBy('created_at')->get();
    }

    /** The connection chosen in Settings › Flespi, if it is still a flespi connection of the organization. */
    public static function telematic(?string $companyUuid = null): ?Telematic
    {
        $companyUuid ??= session('company');
        $uuid = static::setting($companyUuid, static::KEY_TELEMATIC);
        if (!$companyUuid || !is_string($uuid) || $uuid === '') {
            return null;
        }

        return Telematic::where('uuid', $uuid)->where('company_uuid', $companyUuid)->where('provider', static::PROVIDER)->first();
    }

    /** The token of a connection, as Fleet-Ops' flespi provider keeps it. */
    public static function tokenOf(?Telematic $telematic): ?string
    {
        $token = $telematic ? data_get($telematic->credentials, 'token') : null;

        return is_string($token) && trim($token) !== '' ? trim($token) : null;
    }

    /** A token saved by an earlier version of the extension, not yet moved into a connection. */
    public static function legacyToken(?string $companyUuid = null): ?string
    {
        $token = static::setting($companyUuid ?? session('company'), static::KEY_LEGACY);

        return is_string($token) && trim($token) !== '' ? trim($token) : null;
    }

    /** The token the extension calls flespi with: the chosen connection's, else an earlier token. */
    public static function token(?string $companyUuid = null): ?string
    {
        return static::tokenOf(static::telematic($companyUuid)) ?? static::legacyToken($companyUuid);
    }

    /**
     * The organization's stream key, made on first use when `$create`. Messages posted to the
     * receiver with another key, or none, are not kept for an organization that has one.
     */
    public static function receiverKey(?string $companyUuid = null, bool $create = false): ?string
    {
        $companyUuid ??= session('company');
        $key = static::setting($companyUuid, static::KEY_RECEIVER);

        if ((!is_string($key) || $key === '') && $create && $companyUuid) {
            $key = Str::random(40);
            Setting::configure('company.' . $companyUuid . '.' . static::KEY_RECEIVER, $key);
        }

        return is_string($key) && $key !== '' ? $key : null;
    }

    /** Where the organization's flespi stream sends messages: the receiver, with its key. */
    public static function receiverUrl(?string $companyUuid = null): string
    {
        $url = rtrim((string) (config('flespi.webhook_url') ?: Utils::apiUrl(static::RECEIVER_ROUTE)), '/');
        $key = static::receiverKey($companyUuid, true);

        return $key ? $url . (str_contains($url, '?') ? '&' : '?') . 'key=' . $key : $url;
    }

    /** Whether a stream URL carries the organization's key. */
    public static function isSecured(?string $streamUrl, ?string $companyUuid = null): bool
    {
        $key = static::receiverKey($companyUuid);
        if (!$key || !is_string($streamUrl)) {
            return false;
        }
        parse_str((string) parse_url($streamUrl, PHP_URL_QUERY), $query);

        return isset($query['key']) && hash_equals($key, (string) $query['key']);
    }

    /** A company's setting, read without a session for that company (the receiver has none). */
    public static function setting(?string $companyUuid, string $key, $default = null)
    {
        if (!$companyUuid) {
            return $default;
        }

        return Setting::lookupForCompany($companyUuid, $key, $default);
    }
}
