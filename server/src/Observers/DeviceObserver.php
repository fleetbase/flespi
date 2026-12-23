<?php

namespace Fleetbase\Flespi\Observers;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Flespi\Support\FlespiConnection;
use Fleetbase\Flespi\Support\FlespiDevices;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the company's flespi stream sending the messages of its flespi devices: a Fleet-Ops device
 * with provider `flespi` is added to the stream when it is created (or becomes a flespi device),
 * and taken off it when it is deleted. A flespi error is logged, never a reason to refuse the device.
 */
class DeviceObserver
{
    /** A new flespi device belongs to the organization's flespi connection in Fleet-Ops. */
    public function creating(Device $device): void
    {
        if ($this->isFlespi($device) && !$device->telematic_uuid) {
            $device->telematic_uuid = FlespiConnection::telematic($device->company_uuid ?: session('company'))?->uuid;
        }
    }

    public function created(Device $device): void
    {
        if ($this->isFlespi($device)) {
            $this->assign($device);
        }
    }

    public function updated(Device $device): void
    {
        if ($this->isFlespi($device) && $device->wasChanged(['provider', 'device_id'])) {
            $this->assign($device);
        }
    }

    public function deleted(Device $device): void
    {
        if (!$this->isFlespi($device)) {
            return;
        }

        try {
            Stream::removeDevice($device->device_id);
        } catch (\Throwable $e) {
            Log::warning('[flespi] could not take device ' . $device->device_id . ' off the stream: ' . $e->getMessage());
        }
    }

    protected function isFlespi(Device $device): bool
    {
        return $device->provider === FlespiDevices::PROVIDER && !empty($device->device_id);
    }

    protected function assign(Device $device): void
    {
        try {
            Stream::assignDevice($device->device_id);
        } catch (\Throwable $e) {
            Log::warning('[flespi] could not add device ' . $device->device_id . ' to the stream: ' . $e->getMessage());
        }
    }
}
