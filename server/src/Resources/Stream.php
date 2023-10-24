<?php

namespace Fleetbase\Flespi\Resources;

use Fleetbase\Flespi\FlespiResource;

/**
 * @property \Fleetbase\Flespi\Adapters\Stream $adapter
 */
class Stream extends FlespiResource
{
    public string $name = '';
    
    public function update(array $data)
    {
        return $this->adapter->update($this->id, $data);
    }

    public function createDevice(string $deviceId)
    {
        return $this->adapter->createDevice($this->id, $deviceId);
    }

    public function deleteDevice(string $deviceId)
    {
        return $this->adapter->deleteDevice($this->id, $deviceId);
    }

    public function getDevices()
    {
        // do codes
    }
}
