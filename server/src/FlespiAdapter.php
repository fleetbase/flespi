<?php

namespace Fleetbase\Flespi;

/**
 * Base class for all Flespi adapter classes.
 * Extends the Flespi class to provide resource-specific functionalities.
 */
class FlespiAdapter extends Flespi
{
    /**
     * The endpoint URL segment for the specific resource.
     */
    public string $endpoint = '';

    /**
     * Configuration options for the resource.
     */
    public array $options = [];

    /**
     * FlespiResource constructor.
     *
     * @param array $options optional configuration settings
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $this->options  = $options;
        $this->endpoint = data_get($options, 'endpoint', $this->endpoint);
    }

    /**
     * Get the complete endpoint URL by appending optional segments.
     *
     * @param string|null $segments optional segments to append to the base endpoint
     *
     * @return string the complete endpoint URL
     */
    public function endpoint(?string $segments = null)
    {
        return $segments ? $this->endpoint . '/' . $segments : $this->endpoint;
    }

    /**
     * Set the endpoint for the FlespiAdapter.
     *
     * @return void
     */
    public function setEndpoint(?string $endpoint): FlespiAdapter
    {
        $this->endpoint = $endpoint;

        return $this;
    }
}
