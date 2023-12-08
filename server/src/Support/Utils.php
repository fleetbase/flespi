<?php

namespace Fleetbase\Flespi\Support;

use Fleetbase\FleetOps\Support\Utils as SupportUtils;

class Utils extends SupportUtils
{
    /**
     * Retrieves a specified property from the given Flespi event array safely.
     *
     * This method checks if the given $event is an array and the given $property is a string
     * before attempting to access the property within the array. If the property exists, its value
     * is returned. Otherwise, the provided $defaultValue is returned.
     *
     * @param array       $event        the Flespi event array from which to retrieve the property
     * @param string|null $property     the property to retrieve from the event array
     * @param mixed|null  $defaultValue the value to return if the property does not exist or the inputs are invalid
     *
     * @return mixed the value of the specified property if it exists and is valid, or $defaultValue otherwise
     */
    public static function getFlespiEventProperty($event, ?string $property, $defaultValue = null)
    {
        if (!is_array($event) && !is_object($event)) {
            return $defaultValue;
        }

        if (!is_string($property)) {
            return $defaultValue;
        }

        if (isset($event[$property])) {
            return $event[$property];
        }

        // check if object
        if (is_object($event) && property_exists($event, $property)) {
            return $event->{$property};
        }

        return $defaultValue;
    }

    public static function getFlespiEventPropertyAsString($event, $property)
    {
        $value = static::getFlespiEventProperty($event, $property);

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
