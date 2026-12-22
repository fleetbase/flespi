<?php

namespace Fleetbase\Flespi;

use Fleetbase\FleetOps\Models\Device;
use Fleetbase\Flespi\Support\FlespiDevices;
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
                'getEventName' => function (Device $device) {
                    return FlespiDevices::name($device) . ' Speed Alarm Triggered!';
                },
                'getMessage' => function (Device $device) {
                    return FlespiDevices::name($device) . ' has triggered the speed alarm for ' . FlespiDevices::vehicleName(FlespiDevices::vehicle($device));
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getFlespiEventProperty($event, 'speed.alarm.status') === true;
                },
            ],
            [
                'name'         => 'Panic Alarm',
                'description'  => 'Notification when vehicle panic alarm triggered',
                'package'      => 'flespi',
                'getEventName' => function (Device $device) {
                    return FlespiDevices::name($device) . ' Panic Alarm Triggered!';
                },
                'getMessage' => function (Device $device) {
                    return FlespiDevices::name($device) . ' has triggered the panic alarm for ' . FlespiDevices::vehicleName(FlespiDevices::vehicle($device));
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getFlespiEventProperty($event, 'alarm.event') === true;
                },
            ],
            [
                'name'         => 'Harsh Driving Warning',
                'description'  => 'Notification when vehicle device has detected harsh driving',
                'package'      => 'flespi',
                'getEventName' => function (Device $device) {
                    return FlespiDevices::name($device) . ' Detected Harsh Driving';
                },
                'getMessage' => function (Device $device, $event) {
                    $harshAcceleration = (bool) Utils::getFlespiEventProperty($event, 'harsh.acceleration.event');
                    $harshBraking      = (bool) Utils::getFlespiEventProperty($event, 'harsh.braking.event');
                    $harshCornering    = (bool) Utils::getFlespiEventProperty($event, 'harsh.cornering.event');
                    $message           = [FlespiDevices::name($device) . ' has detected harsh driving for ' . FlespiDevices::vehicleName(FlespiDevices::vehicle($device)) . '.'];

                    if ($harshAcceleration) {
                        $message[] = FlespiDevices::vehicleName(FlespiDevices::vehicle($device)) . ' has accelerated harshly.';
                    }

                    if ($harshBraking) {
                        $message[] = FlespiDevices::vehicleName(FlespiDevices::vehicle($device)) . ' has braked harshly.';
                    }

                    if ($harshCornering) {
                        $message[] = FlespiDevices::vehicleName(FlespiDevices::vehicle($device)) . ' has turned a corner harshly.';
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
                'getEventName' => function (Device $device) {
                    return FlespiDevices::name($device) . ' Reported Vehicle Position';
                },
                'getMessage' => function (Device $device) {
                    return FlespiDevices::name($device) . ' has reported a new position for the vehicle ' . FlespiDevices::vehicleName(FlespiDevices::vehicle($device));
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
     * @param array         $event  the event data
     * @param Device $device the device related to the event
     */
    public static function handle(array $event, Device $device): void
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
                    NotificationRegistry::notifyUsingDefinitionName(Notifications\FlespiEventNotification::class, $notificationName, $device, $eventName, $message);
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
            NotificationRegistry::register(Notifications\FlespiEventNotification::class, $eventDefinition);
        }
    }
}
