<?php

namespace Fleetbase\Flespi\Resources;

use Fleetbase\Flespi\FlespiResource;

/**
 * @property \Fleetbase\Flespi\Adapters\Device $adapter
 */
class Device extends FlespiResource
{
    public string $device_type_id = '';
    
    public function update(array $data)
    {
        return $this->adapter->update($this->id, $data);
    }

    public function getCommands()
    {
        return $this->adapter->commands($this->getAttribute('device_type_id'));
    }

    public function sendCommand(Command $command, array $properties = [])
    {
        return $command->send($this, $properties);
    }

    /**
     * Checks if a stream with the specified ID exists for the given device.
     *
     * This method utilizes the `streams` method to obtain a collection of streams
     * for this device, and then employs the `contains` method on the
     * collection to determine if a stream with the specified stream ID exists within
     * that collection.
     *
     * @param string $streamId The ID of the stream to look for.
     *
     * @return bool True if a stream with the specified ID exists for the given device, false otherwise.
     */
    public function hasStream(string $streamId): bool 
    {
        return $this->adapter->hasStream($this->id, $streamId);
    }
}
