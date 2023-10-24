<?php

namespace Fleetbase\Flespi\Adapters;

use Fleetbase\Flespi\FlespiAdapter;

/**
 * Class Webhook
 *
 * Represents a Webhook resource in the Flespi API.
 *
 * @package Fleetbase\Flespi\Adapters
 */
class Webhook extends FlespiAdapter
{
    /**
     * The endpoint URL segment for the Webhook resource.
     *
     * @var string
     */
    public string $endpoint = 'platform/webhooks';

    /**
     * Fetch a Webhook by its ID.
     *
     * @param string $id The ID of the Webhook to fetch.
     * @return \Fleetbase\Flespi\Resources\Webhook The response data from the Flespi API.
     */
    public static function getById(string $id): ?\Fleetbase\Flespi\Resources\Webhook
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Webhook::class)->get($id);
    }

    /**
     * Create a new Webhook using the provided data.
     *
     * @param array $data The data to use for creating the Webhook.
     * @return \Fleetbase\Flespi\Resources\Webhook The response data from the Flespi API.
     */
    public static function create(array $data = []): ?\Fleetbase\Flespi\Resources\Webhook
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Webhook::class)->post($data);
    }

    /**
     * Update a Webhook using the provided ID and data.
     *
     * @param string $id The ID of the Webhook to update.
     * @param array $data The data to use for updating the Webhook.
     * @return \Fleetbase\Flespi\Resources\Webhook The response data from the Flespi API.
     */
    public static function update(string $id, array $data = []): ?\Fleetbase\Flespi\Resources\Webhook
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Webhook::class)->patch($id, $data);
    }

    /**
     * Delete a Webhook using the provided ID.
     *
     * @param string $id The ID of the Webhook to delete.
     * @return \Fleetbase\Flespi\Resources\Webhook The result from the Flespi API.
     */
    public static function delete(string $id): ?\Fleetbase\Flespi\Resources\Webhook
    {
        return static::use(static::class)->setResolvable(\Fleetbase\Flespi\Resources\Webhook::class)->delete($id);
    }

    /**
     * Retrieves logs from a specific Webhook.
     *
     * @param string $id The ID of the Webhook.
     * @param array $params Optional parameters to filter the results.
     * @return ?array An array of logs or null.
     */
    public static function logs(string $id, array $params = []): ?array
    {
        return static::use(static::class)->get($id . '/logs', $params);
    }
}
