<?php

namespace Fleetbase\Flespi\Support;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\FleetOps\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Flespi devices are Fleet-Ops devices whose provider is `flespi` and whose `device_id` is the
 * flespi device id. A device is put in a vehicle by attaching it (`attachable`), which replaced
 * the old `vehicle_devices.vehicle_uuid` column.
 */
class FlespiDevices
{
    public const PROVIDER = 'flespi';

    /** Every Fleet-Ops device, in any company, that stands for this flespi device. */
    public static function forFlespiId($flespiDeviceId): Collection
    {
        if ($flespiDeviceId === null || $flespiDeviceId === '') {
            return collect();
        }

        return Device::where('provider', static::PROVIDER)->where('device_id', (string) $flespiDeviceId)->whereNotNull('company_uuid')->get();
    }

    /** The company's flespi devices. */
    public static function query(?string $companyUuid = null): Builder
    {
        return Device::where('provider', static::PROVIDER)->where('company_uuid', $companyUuid ?? session('company'));
    }

    /** The vehicle a device is attached to, or null. */
    public static function vehicle(?Device $device): ?Vehicle
    {
        if (!$device || !$device->attachable_uuid) {
            return null;
        }

        $type = $device->attachable_type;
        if ($type && $type !== Vehicle::class && !is_a($type, Vehicle::class, true)) {
            return null;
        }

        $vehicle = $device->relationLoaded('attachable') ? $device->attachable : Vehicle::where('uuid', $device->attachable_uuid)->first();

        return $vehicle instanceof Vehicle && $vehicle->company_uuid === $device->company_uuid ? $vehicle : null;
    }

    /** The name a device is shown with. */
    public static function name(?Device $device): string
    {
        return (string) ($device?->name ?: $device?->device_id ?: 'Device');
    }

    /** The name a vehicle is shown with. */
    public static function vehicleName(?Vehicle $vehicle): string
    {
        return (string) ($vehicle?->display_name ?: $vehicle?->plate_number ?: $vehicle?->public_id ?: 'vehicle');
    }
}
