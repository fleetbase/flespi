<?php

/**
 * -------------------------------------------
 * Fleetbase Core API Configuration
 * -------------------------------------------
 */

use Fleetbase\Flespi\Support\Utils;

return [
    'api' => [
        'version' => '0.0.1',
        'routing' => [
            'prefix' => 'flespi',
            'internal_prefix' => 'int'
        ],
    ],
    'access_token' => env('FLESPI_ACCESS_TOKEN'),
    'base_url' => env('FLESPI_BASE_URL'),
    'primary_stream' => env('FLESPI_PRIMARY_STREAM', 'Fleetbase'),
    'webhook_url' => env('FLESPI_WEBHOOK_URL', Utils::apiUrl('flespi/int/v1/streams/receiver'))
];
