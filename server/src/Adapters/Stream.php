<?php

namespace Fleetbase\Flespi\Adapters;

use Fleetbase\Flespi\Flespi;
use Fleetbase\Flespi\FlespiAdapter;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Class Stream
 *
 * Represents a Stream resource in the Flespi API.
 *
 * @package Fleetbase\Flespi\Adapters
 */
class Stream extends FlespiAdapter
{
    /**
     * The primary stream name to use for assigning devices.
     * 
     * @var string
     */
    public const PRIMARY_STREAM = 'Fleetbase';

    /**
     * The endpoint URL segment for the Stream resource.
     *
     * @var string
     */
    public string $endpoint = 'gw/streams';

    /**
     * Retrieves all Stream resources.
     *
     * @param array $params Optional parameters to filter the results.
     * @return \Illuminate\Support\Collection|null An array of Stream resources.
     */
    public static function all(array $params = []): ?\Illuminate\Support\Collection
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Stream::class, true)->get('all', $params);
    }

    /**
     * Creates a new Stream resource.
     *
     * @param array $data The data for the new Stream resource.
     * @return \Fleetbase\Flespi\Resources\Stream|null The created Stream resource.
     */
    public static function create(array $data = []): ?\Fleetbase\Flespi\Resources\Stream
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Stream::class)->post([$data]);
    }

    /**
     * Updates an existing Stream resource.
     *
     * @param string $id The ID of the Stream resource to update.
     * @param array $data The data to update the Stream resource with.
     * @return \Fleetbase\Flespi\Resources\Stream|null The updated Stream resource.
     */
    public static function update(string $id, array $data = []): ?\Fleetbase\Flespi\Resources\Stream
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Stream::class)->put($id, $data);
    }

    /**
     * Deletes an existing Stream resource.
     *
     * @param string $id The ID of the Stream resource to delete.
     * @return \Fleetbase\Flespi\Resources\Stream|null
     */
    public static function delete(string $id): ?\Fleetbase\Flespi\Resources\Stream
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Stream::class)->delete($id);
    }

    /**
     * Returns a Stream instance for the primary configured stream.
     *
     * @return \Fleetbase\Flespi\Resources\Stream|null
     */
    public static function getPrimaryStream(): ?\Fleetbase\Flespi\Resources\Stream
    {
        // get all streams
        $all = static::all();

        // attempt to find primary steam
        $stream = $all->first(function ($stream) {
            return $stream->name === config('flespi.primary_stream', Stream::PRIMARY_STREAM);
        });

        // fallback to current server stream if primary not setup
        if (!$stream) {
            $stream = $all->first(function ($stream) {
                $streamUri = data_get($stream, 'configuration.uri');
                $serverUri = config('flespi.webhook_url', url());

                return Str::contains($streamUri, $serverUri);
            });
        }

        return $stream;
    }

    /**
     * Returns a Stream instance for the current server configuration if possible.
     *
     * @return \Fleetbase\Flespi\Resources\Stream|null
     */
    public static function getCurrentSeverStream(): ?\Fleetbase\Flespi\Resources\Stream
    {
        return static::all()->first(function ($stream) {
            $streamUri = data_get($stream, 'configuration.uri');
            $serverUri = config('flespi.webhook_url', url());

            return Str::contains($streamUri, $serverUri);
        });
    }

    /**
     * Retrieves protocols for a specific Stream.
     *
     * @param string $protocol The protocol to retrieve.
     * @param array $params Optional parameters to filter the results.
     * @return ?array An array of protocols or null.
     */
    public static function protocols(string $protocol, array $params = []): ?array
    {
        return static::use(static::class)->setEndpoint('gw/stream-protocols')->get($protocol);
    }

    /**
     * Creates a new message in a specific Stream.
     *
     * @param string $id The ID of the Stream.
     * @param array $data The data for the new message.
     * @return ?\Fleetbase\Flespi\Resources\Message|null The created message or null.
     */
    public static function createMessage(string $id, array $data = []): ?\Fleetbase\Flespi\Resources\Message
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Message::class)->post($id . '/messages', $data);
    }

    /**
     * Deletes a message from a specific Stream.
     *
     * @param string $id The ID of the message to delete.
     * @return ?\Fleetbase\Flespi\Resources\Message|null The deleted message or null.
     */
    public static function deleteMessage(string $id): ?\Fleetbase\Flespi\Resources\Message
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Message::class)->delete($id . '/messages');
    }

    /**
     * Retrieves packets from a specific Stream.
     *
     * @param string $id The ID of the Stream.
     * @param array $params Optional parameters to filter the results.
     * @return ?array An array of packets or null.
     */
    public static function packets(string $id, array $params = []): ?array
    {
        return static::use(static::class)->get($id . '/packets', $params);
    }

    /**
     * Retrieves logs from a specific Stream.
     *
     * @param string $id The ID of the Stream.
     * @param array $params Optional parameters to filter the results.
     * @return ?array An array of logs or null.
     */
    public static function logs(string $id, array $params = []): ?array
    {
        return static::use(static::class)->get($id . '/logs', $params);
    }

    /**
     * Creates a device for a specified Stream.
     *
     * @param string $id The identifier of the Stream.
     * @param string $deviceId The identifier of the device.
     *
     * @return ?array The created device or null if unsuccessful.
     */
    public static function createDevice(string $id, string $deviceId): ?array
    {
        $response = static::use(static::class)->post($id . '/devices/' . $deviceId);

        if (is_array($response)) {
            return Arr::first($response);
        }

        return $response;
    }

    /**
     * Retrieves the devices for a specified Stream and device identifier.
     *
     * @param string $id The identifier of the Stream.
     * @param string $device The identifier of the device.
     * @param array $params Optional parameters to filter the results.
     *
     * @return ?array The retrieved devices or null if not found.
     */
    public static function devices(string $id, string $device, array $params = []): ?array
    {
        return static::use(static::class)->get($id . '/devices/' . $device, $params);
    }

    /**
     * Deletes a device from a specified Stream.
     *
     * @param string $id The identifier of the Stream.
     * @param string $device The identifier of the device.
     *
     * @return ?array Information about the deletion or null if unsuccessful.
     */
    public static function deleteDevice(string $id, string $deviceId): ?array
    {
        $response = static::use(static::class)->delete($id . '/devices/' . $deviceId);

        if (is_array($response)) {
            return Arr::first($response);
        }

        return $response;
    }

    /**
     * Assigns a device to a primary stream, creating a new primary stream if necessary.
     *
     * This method attempts to assign the specified device to a primary stream.
     * If a primary stream exists, it checks if the device is already assigned to it.
     * If not, it assigns the device to the primary stream. If a primary stream does not
     * exist, it creates a new primary stream and then assigns the device to it.
     *
     * @param string $deviceId The ID of the device to assign to a stream.
     *
     * @return mixed The result of the device assignment operation.
     */
    public static function assignDevice(string $deviceId)
    {
        $stream = static::getPrimaryStream();

        // If primary stream found assign the device
        if ($stream) {
            // Check if device has this stream assigned
            $isAssignedAlready = Device::hasStream($deviceId, $stream->id);

            // If device is not assigned to stream, assign it
            if (!$isAssignedAlready) {
                return $stream->createDevice($deviceId);
            }

            // Return assignment immitation
            return [
                'stream_id' => (int) $stream->id,
                'auto_created' => false,
                'device_id' => (int) $deviceId
            ];
        }

        // If no stream exists create a primary stream
        try {
            $stream = static::create([
                'configuration' => [
                    'uri' => Flespi::webhookUrl('flespi/int/v1/devices/update-data')
                ],
                'protocol_id' => 7,
                'name' => config('flespi.primary_stream', Stream::PRIMARY_STREAM)
            ]);
        } catch (\Exception $e) {
            // If there is an exception when creating the primary stream
            $error = $e->getMessage();

            // If already has the maximum amount of streams
            // We should find the existing stream and use it
            if (Str::contains($error, 'limit on maximum quantity')) {
                $allStreams = static::all();
                $stream = $allStreams->first();
            }
        }

        // Assign the device
        return $stream->createDevice($deviceId);
    }

    public static function removeDevice(string $deviceId)
    {
        $stream = static::getPrimaryStream();

        // If primary stream found assign the device
        if ($stream) {
            // Check if device has this stream assigned
            $isAssignedAlready = Device::hasStream($deviceId, $stream->id);

            // If device is not assigned to stream, assign it
            if (!$isAssignedAlready) {
                return $stream->deleteDevice($deviceId);
            }

            // Return assignment immitation
            return [];
        }
    }
}
