<?php

namespace Fleetbase\Flespi;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Support\NotificationRegistry;

/**
 * Class FlespiEventHandler.
 *
 * Handles events related to Flespi.
 */
class FlespiEventHandler
{
    /**
     * @var array list of events that this handler listens to
     */
    public static array $events;

    /**
     * Setup method to initialize the events.
     */
    public static function setup(): void
    {
        static::$events = [
            [
                'name'         => 'Speed Alarm',
                'description'  => 'Notification when vehicle speed alarm triggered',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Speed Alarm Triggered!';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has triggered the speed alarm for ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getFlespiEventProperty($event, 'speed.alarm.status') === true;
                },
            ],
            [
                'name'         => 'Panic Alarm',
                'description'  => 'Notification when vehicle panic alarm triggered',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Panic Alarm Triggered!';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has triggered the panic alarm for ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getFlespiEventProperty($event, 'alarm.event') === true;
                },
            ],
            [
                'name'         => 'Harsh Driving Warning',
                'description'  => 'Notification when vehicle device has detected harsh driving',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Detected Harsh Driving';
                },
                'getMessage' => function (VehicleDevice $device, $event) {
                    $harshAcceleration = (bool) Utils::getFlespiEventProperty($event, 'harsh.acceleration.event');
                    $harshBraking      = (bool) Utils::getFlespiEventProperty($event, 'harsh.braking.event');
                    $harshCornering    = (bool) Utils::getFlespiEventProperty($event, 'harsh.cornering.event');
                    $message           = [$device->device_name . ' has detected harsh driving for ' . $device->vehicle->displayName . '.'];

                    if ($harshAcceleration) {
                        $message[] = $device->vehicle->displayName . ' has accelerated harshly.';
                    }

                    if ($harshBraking) {
                        $message[] = $device->vehicle->displayName . ' has braked harshly.';
                    }

                    if ($harshCornering) {
                        $message[] = $device->vehicle->displayName . ' has turned a corner harshly.';
                    }

                    return implode("\n", $message);
                },
                'onEvent' => function (array $event) {
                    $harshAcceleration = (bool) Utils::getFlespiEventProperty($event, 'harsh.acceleration.event');
                    $harshBraking      = (bool) Utils::getFlespiEventProperty($event, 'harsh.braking.event');
                    $harshCornering    = (bool) Utils::getFlespiEventProperty($event, 'harsh.cornering.event');

                    return $harshAcceleration || $harshBraking || $harshCornering;
                },
            ],
            [
                'name'         => 'Position Reported',
                'description'  => 'Notification when vehicle position has changed',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Reported Vehicle Position';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has reported a new position for the vehicle ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    $latitude  = Utils::getFlespiEventProperty($event, 'position.latitude');
                    $longitude = Utils::getFlespiEventProperty($event, 'position.longitude');

                    return $latitude && $longitude;
                },
            ],
        ];
    }

    /**
     * Handles an incoming event.
     *
     * @param array                                    $event  the event data
     * @param \Fleetbase\FleetOps\Models\VehicleDevice $device the device related to the event
     */
    public static function handle(array $event, VehicleDevice $device): void
    {
        foreach (static::$events as $eventDefinition) {
            if (isset($eventDefinition['onEvent']) && is_callable($eventDefinition['onEvent'])) {
                $shouldTriggerEvent = $eventDefinition['onEvent']($event);
                $notificationName   = data_get($eventDefinition, 'name');
                $eventName          = $notificationName;
                $message            = data_get($eventDefinition, 'description');

                if (isset($eventDefinition['getEventName']) && is_callable($eventDefinition['getEventName'])) {
                    $eventName = $eventDefinition['getEventName']($device, $event);
                }
                if (isset($eventDefinition['getMessage']) && is_callable($eventDefinition['getMessage'])) {
                    $message = $eventDefinition['getMessage']($device, $event);
                }

                if ($shouldTriggerEvent) {
                    NotificationRegistry::notifyUsingDefinitionName(\Fleetbase\Flespi\Notifications\FlespiEventNotification::class, $notificationName, $device, $eventName, $message);
                }
            }
        }
    }

    /**
     * Registers the events as notifications.
     */
    public static function registerEventsAsNotifications(): void
    {
        foreach (static::$events as $eventDefinition) {
            NotificationRegistry::register(\Fleetbase\Flespi\Notifications\FlespiEventNotification::class, $eventDefinition);
        }
    }
}
