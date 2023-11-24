<?php

namespace Fleetbase\Flespi\Support;

use Illuminate\Support\Facades\Http;

class FlespiIntegration
{
    private static function getClient()
    {
        $access_token = config('flespi.access_token');

        return Http::withHeaders([
            'Authorization' => 'FlespiToken ' . $access_token,
            'Content-Type'  => 'application/x-www-form-urlencoded',
        ]);
    }

    /**
     * Create a new device.
     *
     * @param array $data the data to create the device with
     *
     * @return mixed the cURL response or false on failure
     */
    public static function createDevice(array $data)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices';
        $response         = self::getClient()->post($resourceEndpoint, $data);

        return $response;
    }

    /**
     * Retrieve information about all devices.
     *
     * @return mixed the HTTP response or false on failure
     */
    public static function getDevices()
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/all';
        $response         = self::getClient()->get($resourceEndpoint);

        return $response;
    }

    /**
     * Retrieve information about a device by its ID.
     *
     * @param int $id the ID of the device to retrieve
     *
     * @return mixed the cURL response or false on failure
     */
    public static function getDeviceById($id)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/' . $id;
        $response         = self::getClient()->get($resourceEndpoint);

        return $response;
    }

    /**
     * Retrieve messages for a device by its ID.
     *
     * @param int $id the ID of the device to retrieve messages for
     *
     * @return mixed the cURL response or false on failure
     */
    public static function getMessagesById($id)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/' . $id . '/messages';
        $response         = self::getClient()->get($resourceEndpoint);

        return $response;
    }

    /**
     * Update information about a device by its ID.
     *
     * @param int    $id   the ID of the device to update
     * @param object $data the data to update the device with
     *
     * @return mixed the cURL response or false on failure
     */
    public static function updateDeviceById($data, $id)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/' . $id;
        $response         = self::getClient()->patch($resourceEndpoint, $data);

        return $response;
    }

    /**
     * Delete a device by its ID.
     *
     * @param string $id the ID of the device to delete
     *
     * @return mixed the cURL response or false on failure
     */
    public static function deleteDeviceById($id)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/' . $id;
        $response         = self::getClient()->delete($resourceEndpoint);

        return $response;
    }

    /**
     * Create a new stream or assign an existing stream to a device.
     *
     * @param int $deviceId the ID of the device
     *
     * @return mixed the cURL response or false on failure
     */
    public static function createOrAssignDeviceToStream($deviceId)
    {
        $base_url       = config('flespi.base_url');
        $server_api_url = url('/flespi/int/v1/devices/update-data');

        // Define data for creating a new stream
        $dataRequest = [
            'configuration' => [
                'uri' => $server_api_url,
            ],
            'protocol_id' => 7,
            'name'        => 'Fleetbase webhook',
        ];

        $fetchAllStream = self::getClient()->get($base_url . '/gw/streams/all');
        $responseArray  = json_decode($fetchAllStream, true);

        $allStreams = isset($responseArray['result']) && is_array($responseArray['result']) ? $responseArray['result'] : [];

        // Filter streams that contain the server API URL
        $filteredStreams = array_filter($allStreams, function ($stream) use ($server_api_url) {
            return strpos($stream['configuration']['uri'], $server_api_url) !== false;
        });

        if (count($filteredStreams) > 0) {
            $allStreamOfDevice     = self::getClient()->get("$base_url/gw/streams/all/devices/$deviceId");
            $responseArrayOfDevice = json_decode($allStreamOfDevice, true);
            $deviceStreams         = isset($responseArrayOfDevice['result']) && is_array($responseArrayOfDevice['result']) ? $responseArrayOfDevice['result'] : [];

            $checkStreamId = null;
            foreach ($deviceStreams as $deviceStream) {
                if (in_array($deviceStream['stream_id'], array_column($filteredStreams, 'id'))) {
                    $checkStreamId = $deviceStream['stream_id'];
                    break;
                }
            }

            if ($checkStreamId === null || empty($deviceStreams)) {
                $streamId = $filteredStreams[0]['id'];

                return self::createStreamForDevice($base_url, $streamId, $deviceId);
            }
        } else {
            $responseNewStream = self::getClient()->post($base_url . '/gw/streams', [$dataRequest]);

            $deviceStreams = json_decode($responseNewStream, true);

            if (!empty($deviceStreams['result'])) {
                // If a new stream is created, assign it to the device
                $streamId = $deviceStreams['result'][0]['id'];

                return self::createStreamForDevice($base_url, $streamId, $deviceId);
            }
        }
    }

    private static function createStreamForDevice($baseUrl, $streamId, $deviceId)
    {
        $resourceEndpoint = $baseUrl . '/gw/streams/' . $streamId . '/devices/' . $deviceId;

        return self::getClient()->send('POST', $resourceEndpoint);
    }

    public static function sendCommand($data)
    {
        $dataRequest = [
            'name'       => $data['command_name'],
            'properties' => empty($data['command_properties']) ? (object) [] : $data['command_properties'],
        ];
        $resourceEndpoint = config('flespi.base_url') . '/gw/devices/' . $data['device_id'] . '/commands';
        $response         = self::getClient()->post($resourceEndpoint, [$dataRequest]);

        return $response;
    }

    public static function getAllCommandsByDeviceType($data)
    {
        $resourceEndpoint = config('flespi.base_url') . '/gw/channel-protocols/all/device-types/' . $data['device_type'] . '?fields=commands';
        $response         = self::getClient()->get($resourceEndpoint);

        return $response;
    }
}
