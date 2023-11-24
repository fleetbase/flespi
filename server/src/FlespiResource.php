<?php

namespace Fleetbase\Flespi;

/**
 * Class FlespiResource.
 *
 * Represents a resource in the Flespi system.
 */
class FlespiResource
{
    /**
     * The Flespi adapter used for communication with the Flespi API.
     *
     * @var ?\Fleetbase\Flespi\FlespiAdapter
     */
    protected ?FlespiAdapter $adapter;

    /**
     * The data associated with this Flespi resource.
     */
    protected array $data = [];

    /**
     * The resource ID.
     */
    public string $id;

    /**
     * Constructs a new FlespiResource instance.
     *
     * @param FlespiAdapter $adapter the Flespi adapter to use
     * @param array         $data    the initial data for this resource
     */
    public function __construct(FlespiAdapter $adapter, array $data = [])
    {
        $this->adapter = $adapter;
        $this->data    = $this->setAttributes($data);
    }

    /**
     * Sets the attributes for this Flespi resource.
     *
     * @param array $data the data to set as attributes
     *
     * @return array the data that was set
     */
    public function setAttributes(array $data = [])
    {
        foreach ($data as $key => $value) {
            $this->{$key} = $value;
        }

        return $data;
    }

    /**
     * Retrieves the value of a specified attribute.
     *
     * This method will return the value of the attribute identified by the given key.
     * If the attribute does not exist or its value is null, the provided default value will be returned.
     *
     * @param string $key          the name of the attribute to retrieve
     * @param mixed  $defaultValue the value to return if the attribute does not exist or its value is null
     *
     * @return mixed the value of the specified attribute, or the default value if the attribute does not exist or its value is null
     */
    public function getAttribute($key, $defaultValue = null)
    {
        $value = $this->{$key};

        if ($value === null) {
            return $defaultValue;
        }

        return $value;
    }

    /**
     * Convert resource to array.
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Convert resource into Json.
     *
     * @return array
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }
}
