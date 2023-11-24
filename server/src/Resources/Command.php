<?php

namespace Fleetbase\Flespi\Resources;

use Fleetbase\Flespi\FlespiAdapter;
use Fleetbase\Flespi\FlespiResource;
use Fleetbase\Support\Utils;

/**
 * @property \Fleetbase\Flespi\FlespiAdapter $adapter
 */
class Command extends FlespiResource
{
    public string $name = '';

    public function send(Device $device, array $properties = [])
    {
        return $this->adapter->post('gw/devices/' . $device->id . '/commands', [
            [
                'name'       => $this->name,
                'properties' => Utils::createObject($properties),
            ],
        ]);
    }

    public static function execute(string $deviceId, string $commandName, array $properties = [])
    {
        $adapter = new FlespiAdapter();

        return $adapter->post('gw/devices/' . $deviceId . '/commands', [
            [
                'name'       => $commandName,
                'properties' => Utils::createObject($properties),
            ],
        ]);
    }
}
