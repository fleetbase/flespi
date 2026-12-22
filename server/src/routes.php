<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::prefix(config('flespi.api.routing.prefix', 'flespi'))->namespace('Fleetbase\Flespi\Http\Controllers')->group(
    function ($router) {
        $router->get('/test', 'FlespiController@test');
        /*
        |--------------------------------------------------------------------------
        | Internal Flespi Integration API Routes
        |--------------------------------------------------------------------------
        |
        | Primary internal routes for console.
        */
        $router->prefix(config('flespi.api.routing.internal_prefix', 'int'))->group(
            function ($router) {
                $router->group(
                    ['prefix' => 'v1', 'middleware' => [Spatie\ResponseCache\Middlewares\DoNotCacheResponse::class]],
                    function ($router) {
                        $router->get('/', 'FlespiController@welcome');
                        $router->group(['middleware' => ['fleetbase.protected']], function ($router) {
                            $router->get('settings', 'FlespiController@getSettings');
                            $router->post('settings', 'FlespiController@saveSettings');
                            $router->post('reset-primary-stream-url', 'FlespiController@resetPrimaryStreamUrl');
                            $router->post('move-token', 'FlespiController@moveLegacyToken');
                        });
                        $router->group(
                            ['prefix' => 'devices', 'middleware' => ['fleetbase.protected']],
                            function ($router) {
                                $router->post('/', 'DeviceController@create');
                                $router->get('/', 'DeviceController@list');
                                $router->get('configured-commands', 'DeviceController@configuredCommands');
                                $router->get('{id}', 'DeviceController@get');
                                $router->patch('{id}', 'DeviceController@update');
                                $router->delete('{id}', 'DeviceController@delete');
                                $router->get('{id}/messages', 'DeviceController@messages');
                                $router->get('{id}/commands', 'DeviceController@commands');
                                $router->get('{deviceTypeId}/commands-by-type', 'DeviceController@commandsByDeviceType');
                                $router->post('{id}/send-command', 'DeviceController@sendCommand');
                            }
                        );
                        $router->group(
                            ['prefix' => 'streams'],
                            function ($router) {
                                // protected stream routes
                                $router->group(['middleware' => ['fleetbase.protected']], function ($router) {
                                    $router->get('settings', 'FlespiController@getSettings');
                                    $router->get('primary', 'StreamController@getPrimaryStream');
                                });

                                // unprotected
                                $router->any('receiver', 'StreamController@receiver');
                            }
                        );
                        $router->group(
                            ['prefix' => 'events', 'middleware' => ['fleetbase.protected']],
                            function ($router) {
                                $router->get('/', 'EventController@all');
                                $router->get('codes', 'EventController@getFilterableEventCodes');
                                $router->get('vehicle', 'EventController@getFilterableEventsVehicle');
                                $router->get('properties', 'EventController@getAllEventProperties');
                                $router->post('resolve', 'EventController@resolveEvents');
                            }
                        );
                    }
                );
            }
        );
    }
);
