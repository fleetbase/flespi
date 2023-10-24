<?php

namespace Fleetbase\Flespi;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * Class Flespi
 *
 * API wrapper for Flespi.
 */
class Flespi
{
    /**
     * Singleton instance of the Flespi class.
     *
     * @var \Fleetbase\Flespi\Flespi|null
     */
    protected static ?Flespi $instance = null;

    /**
     * The adapter being used to make API calls on.
     *
     * @var \Fleetbase\Flespi\FlespiAdapter|null
     */
    protected static ?FlespiAdapter $adapter = null;

    /**
     * The resolvable Flespi resource.
     *
     * @var string|null
     */
    protected ?string $resolvable = null;

    /**
     * Determines if should resolve to a collection of resources.
     *
     * @var boolean
     */
    protected bool $shouldResolveCollection = false;

    /**
     * @var string The access token for authentication.
     */
    protected string $accessToken;

    /**
     * @var string The base URL for the Flespi API.
     */
    protected string $baseUrl = 'https://flespi.io';

    /**
     * Flespi constructor.
     *
     * @param array $options Optional configuration settings including 'access_token' and 'base_url'.
     */
    public function __construct(array $options = [])
    {
        $this->accessToken = data_get($options, 'access_token', config('flespi.access_token'));
        $this->baseUrl = data_get($options, 'base_url', config('flespi.base_url', $this->baseUrl));
    }

    /**
     * Returns a singleton instance of the Flespi class, optionally initialized with a resource.
     *
     * @param array $options Optional configuration options for the instance.
     * @param string|null $adapter Optional name of the adapter class to initialize.
     * @return Flespi The singleton instance of the Flespi class.
     */
    public static function instance(array $options = [], $adapter = null): Flespi
    {
        static::$instance = new static($options);

        if ($adapter) {
            return static::$instance->use($adapter, $options);
        }

        return static::$instance;
    }

    /**
     * Initializes and returns an instance of the specified adapter.
     *
     * @param string $adapter The name of the resource class to initialize.
     * @param array $options Optional configuration options for the adapter.
     * @return mixed The initialized resource instance.
     */
    public static function use($adapter, array $options = [])
    {
        static::$adapter = new $adapter($options);
        return static::$adapter;
    }

    /**
     * Set the Resource which should be resolved from the API response.
     *
     * @param string $resource
     * @param bool $asCollection - If should resolve to a collection of Resources
     * @return \Fleetbase\Flespi\Flespi
     */
    public function setResolvable(string $resource, bool $asCollection = false): Flespi
    {
        $this->resolvable = $resource;
        $this->shouldResolveCollection = $asCollection;
        return $this;
    }

    /**
     * Make a GET request to Flespi API.
     *
     * @param string $endpoint The API endpoint, if an array it will be treated as $params.
     * @param array  $params   The query parameters.
     *
     * @return array|FlespiResource The response data.
     *
     * @throws \Exception If the HTTP request fails.
     */
    public function get($endpoint, array $params = [])
    {
        // if endpoint is the params
        if (is_array($endpoint) && empty($params)) {
            $params = $endpoint;
            $endpoint = null;
        }

        return $this->request('GET', $endpoint, $params);
    }

    /**
     * Make a POST request to Flespi API.
     *
     * @param string|array $endpoint The API endpoint, if an array it will be treated as $data.
     * @param array  $data     The request payload.
     *
     * @return array|FlespiResource The response data.
     *
     * @throws \Exception If the HTTP request fails.
     */
    public function post($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data = $endpoint;
            $endpoint = null;
        }

        return $this->request('POST', $endpoint, $data);
    }

    /**
     * Make a PATCH request to Flespi API.
     *
     * @param string|array $endpoint The API endpoint, if an array it will be treated as $data.
     * @param array  $data     The request payload.
     *
     * @return array|FlespiResource The response data.
     *
     * @throws \Exception If the HTTP request fails.
     */
    public function patch($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data = $endpoint;
            $endpoint = null;
        }

        return $this->request('PATCH', $endpoint, $data);
    }

    /**
     * Make a PUT request to Flespi API.
     *
     * @param string|array $endpoint The API endpoint, if an array it will be treated as $data.
     * @param array  $data     The request payload.
     *
     * @return array|FlespiResource The response data.
     *
     * @throws \Exception If the HTTP request fails.
     */
    public function put($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data = $endpoint;
            $endpoint = null;
        }

        return $this->request('PUT', $endpoint, $data);
    }

    /**
     * Make an HTTP request to Flespi API.
     *
     * @param string $method   The HTTP method.
     * @param string|null $endpoint The API endpoint.
     * @param array  $data     The query parameters or request payload.
     *
     * @return array|FlespiResource The response data.
     *
     * @throws \Exception If the HTTP request fails.
     */
    private function request(string $method, ?string $endpoint = null, array $data = [])
    {
        $url = $this->baseUrl;

        if (static::$adapter instanceof FlespiAdapter) {
            $url .= '/' . static::$adapter->endpoint($endpoint);
        } else if (is_string($endpoint)) {
            $url .= '/' . $endpoint;
        }

        $headers = [
            'Authorization' => "FlespiToken {$this->accessToken}",
        ];

        // dd($url, $data);

        if (empty($data)) {
            $response = Http::withHeaders($headers)->send($method, $url);
        } else {
            $response = Http::withHeaders($headers)->{$method}($url, $data);
        }

        if ($response instanceof \Illuminate\Http\Client\Response) {
            if ($response->successful()) {
                $json = $response->json();

                // Handle error is errors present in response
                if (isset($json['errors']) && !empty($json['errors'])) {
                    $error = Arr::first($json['errors']);
                    $reason = data_get($error, 'reason', 'Flespi API Request Failed!');
                    $code = data_get($error, 'code', 0);

                    throw new \Exception($reason, $code);
                }

                if ($this->resolvable) {
                    $result = array_values(data_get($json, 'result', []));

                    if ($this->shouldResolveCollection) {
                        return collect($result)->map(function ($res) {
                            return new $this->resolvable(static::$adapter, $res);
                        });
                    }

                    return new $this->resolvable(static::$adapter, Arr::first($result));
                }

                return static::getResponseUsingKey($json, 'result');
            }

            // error json
            $json = $response->json();

            // Handle error is errors present in response
            if (isset($json['errors']) && !empty($json['errors'])) {
                $error = Arr::first($json['errors']);
                $reason = data_get($error, 'reason', 'Flespi API Request Failed!');
                $code = data_get($error, 'code', 0);

                throw new \Exception($reason, $code);
            }
        }

        throw new \Exception("HTTP request failed: {$response->status()} for {$url} - Response: {$response->body()}");
    }

    /**
     * Searches for a specified key within an array and any nested arrays, returning its associated value.
     *
     * This method first checks if the specified key exists in the provided array.
     * If found, it returns the associated value. If not found, it recursively searches
     * through any nested arrays for the specified key. If the key is still not found,
     * the method returns null.
     *
     * @param array $array The array to search.
     * @param mixed $key The key to look for within the array and any nested arrays.
     *
     * @return mixed The value associated with the specified key, or null if the key is not found.
     */
    protected static function getResponseUsingKey(array $array, $key)
    {
        // Check if the key exists in the current array
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }

        // Recursively search through nested arrays
        foreach ($array as $value) {
            if (is_array($value)) {
                $result = static::getResponseUsingKey($value, $key);
                if ($result !== null) {
                    return $result;
                }
            }
        }

        // Return null if the key is not found
        return $array;
    }

    /**
     * Constructs a complete webhook URL using a base URL from configuration, a URI, and optional parameters.
     *
     * This method retrieves the base webhook URL from the application's configuration,
     * appends the given URI, and if provided, appends query parameters.
     *
     * @param string $uri The URI to append to the base webhook URL.
     * @param array $params Optional associative array of query parameters to append to the URL.
     *
     * @return string The complete webhook URL.
     */
    public static function webhookUrl(string $uri, array $params = []): string
    {
        $baseUri = config('flespi.webhook_url');

        // Ensure that there are no trailing or leading slashes that could result in a malformed URL
        $baseUri = rtrim($baseUri, '/');
        $uri = ltrim($uri, '/');

        $completeUrl = $baseUri . '/' . $uri;

        // Append query parameters if provided
        if (!empty($params)) {
            $query = http_build_query($params);
            $completeUrl .= '?' . $query;
        }

        return $completeUrl;
    }
}
