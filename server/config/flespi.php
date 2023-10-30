<?php

/**
 * -------------------------------------------
 * Fleetbase Core API Configuration
 * -------------------------------------------
 */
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
    'webhook_url' => env('FLESPI_WEBHOOK_URL', url('flespi/int/v1/streams/receiver'))
];
