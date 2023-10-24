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
     *
     * @var string
     */
    public string $endpoint = '';

    /**
     * Configuration options for the resource.
     *
     * @var array
     */
    public array $options = [];

    /**
     * FlespiResource constructor.
     *
     * @param array $options Optional configuration settings.
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $this->options = $options;
        $this->endpoint = data_get($options, 'endpoint', $this->endpoint);
    }

    /**
     * Get the complete endpoint URL by appending optional segments.
     *
     * @param string|null $segments Optional segments to append to the base endpoint.
     * @return string The complete endpoint URL.
     */
    public function endpoint(?string $segments = null)
    {
        return $segments ? $this->endpoint . '/' . $segments : $this->endpoint;
    }

    /**
     * Set the endpoint for the FlespiAdapter.
     *
     * @param string|null $endpoint
     * @return void
     */
    public function setEndpoint(?string $endpoint): FlespiAdapter
    {
        $this->endpoint = $endpoint;
        return $this;
    }
}
