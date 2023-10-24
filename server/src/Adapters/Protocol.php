<?php

namespace Fleetbase\Flespi\Adapters;

use Fleetbase\Flespi\FlespiAdapter;

/**
 * Class Protocol
 *
 * Represents a Protocol resource in the Flespi API.
 *
 * @package Fleetbase\Flespi\Adapters
 */
class Protocol extends FlespiAdapter
{
    /**
     * The endpoint URL segment for the Stream resource.
     *
     * @var string
     */
    public string $endpoint = 'gw';

    /**
     * Array of supported protocols.
     *
     * @var array
     */
    public static array $supported = [
        'teltonika',
        'queclink',
        'concox',
        'ruptela',
        'calamp',
        'suntech',
        'topflytech',
        'atrack',
        'howen',
        'eview',
        'xirgo',
        'sinotrack',
        'maxtrack',
        'neoway',
        'okai',
        'fitrider',
        'xirgo-mqtt',
        'bce',
        'galileosky',
        'navtelecom'
    ];

    /**
     * Fetch all channels for a given protocol.
     *
     * @param string $protocol The protocol for which channels are to be fetched.
     *
     * @return mixed The result from the Flespi API.
     */
    public static function channels(string $protocol)
    {
        return static::use(static::class)->get('channel-protocols/' . $protocol);
    }

    /**
     * Fetch all channels for a given protocol and device type.
     *
     * @param string $protocol The protocol for which channels are to be fetched.
     * @param string $deviceType The device type for which channels are to be fetched.
     *
     * @return mixed The result from the Flespi API.
     */
    public static function channelsForDeviceType(string $protocol, string $deviceType)
    {
        return static::use(static::class)->get('channel-protocols/' . $protocol . '\/device-types/' . $deviceType);
    }

    /**
     * Fetch all message parameters for a given selector.
     *
     * @param string $selector The selector for which message parameters are to be fetched.
     *
     * @return mixed The result from the Flespi API.
     */
    public static function messageParameters(string $selector)
    {
        return static::use(static::class)->get('message-parameters/' . $selector);
    }

    /**
     * Fetch all streams for a given protocol.
     *
     * @param string $protocol The protocol for which streams are to be fetched.
     *
     * @return mixed The result from the Flespi API.
     */
    public static function streams(string $protocol)
    {
        return static::use(static::class)->get('stream-protocols/' . $protocol);
    }

    /**
     * Fetch all plugin types for a given plugin type.
     *
     * @param string $pluginType The plugin type for which types are to be fetched.
     *
     * @return mixed The result from the Flespi API.
     */
    public static function pluginTypes(string $pluginType)
    {
        return static::use(static::class)->get('plugin-types/' . $pluginType);
    }
}
