<?php

namespace Fleetbase\Flespi\Adapters;

use Fleetbase\Flespi\FlespiAdapter;

/**
 * Class Device
 *
 * Represents a Device resource in the Flespi API.
 *
 * @package Fleetbase\Flespi\Adapters
 */
class Device extends FlespiAdapter
{
    /**
     * The endpoint URL segment for the Device resource.
     *
     * @var string
     */
    public string $endpoint = 'gw/devices';

    /**
     * Fetch all devices with optional parameters.
     *
     * @param array $params Optional parameters to filter the devices.
     * @return \Illuminate\Support\Collection The result from the Flespi API.
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Device::class, true)->get('all', $params);
    }

    /**
     * Create a new device using the provided data.
     *
     * @param array $data The data to use for creating the device.
     * @return \Fleetbase\Flespi\Resources\Device The response data from the Flespi API.
     */
    public static function create(array $data = []): ?\Fleetbase\Flespi\Resources\Device
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Device::class)->post($data);
    }

    /**
     * Update a device using the provided ID and data.
     *
     * @param string $id The ID of the device to update.
     * @param array $data The data to use for updating the device.
     * @return \Fleetbase\Flespi\Resources\Device The response data from the Flespi API.
     */
    public static function update(string $id, array $data = []): ?\Fleetbase\Flespi\Resources\Device
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Device::class)->patch($id, $data);
    }

    /**
     * Delete a device using the provided ID.
     *
     * @param string $id The ID of the device to delete.
     * @return \Fleetbase\Flespi\Resources\Device The result from the Flespi API.
     */
    public static function delete(string $id): ?\Fleetbase\Flespi\Resources\Device
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Device::class)->delete($id);
    }

    /**
     * Fetch a device by its ID.
     *
     * @param string $id The ID of the device to fetch.
     * @return \Fleetbase\Flespi\Resources\Device The response data from the Flespi API.
     */
    public static function getById(string $id): ?\Fleetbase\Flespi\Resources\Device
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Device::class)->get($id);
    }

    /**
     * Fetch messages for a device by its ID.
     *
     * @param string $id The ID of the device to fetch messages for.
     * @return \Illuminate\Support\Collection|null The response data from the Flespi API.
     */
    public static function messages(string $id): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Message::class, true)->get($id . '/messages');
    }

    /**
     * Fetch all streams for a device by its ID.
     *
     * @param string $id The ID of the device to fetch messages for.
     * @return \Illuminate\Support\Collection|null The response data from the Flespi API.
     */
    public static function streams(string $id, array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Stream::class, true)->setEndpoint('gw/streams/all/devices')->get($id, $params);
    }

    /**
     * Checks if a stream with the specified ID exists for the given device.
     *
     * This method utilizes the `streams` method to obtain a collection of streams
     * for the specified device ID, and then employs the `contains` method on the
     * collection to determine if a stream with the specified stream ID exists within
     * that collection.
     *
     * @param string $deviceId The ID of the device.
     * @param string $streamId The ID of the stream to look for.
     *
     * @return bool True if a stream with the specified ID exists for the given device, false otherwise.
     */
    public static function hasStream(string $deviceId, string $streamId): bool
    {
        return static::streams($deviceId)->contains(function ($stream) use ($streamId) {
            return (int) $stream->getAttribute('stream_id') === (int) $streamId;
        });
    }

    /**
     * Retrieves the commands available for a specified device type.
     *
     * This method fetches the commands from the Flespi API endpoint for the given device type.
     *
     * @param string $deviceType The type of the device for which to retrieve commands.
     *
     * @return mixed The commands available for the specified device type.
     */
    public static function commands(string $deviceType): ?\Illuminate\Support\Collection
    {
        $response = static::use(static::class)->setEndpoint('gw/channel-protocols/all/device-types')->get($deviceType, ['fields' => 'commands']);
        $commands = static::getResponseUsingKey($response, 'commands');

        // resolve into command resources
        if (is_array($commands)) {
            return collect($commands)->map(function ($command) {
                return new \Fleetbase\Flespi\Resources\Command(new \Fleetbase\Flespi\FlespiAdapter(), $command);
            });
        }

        return null;
    }
}
