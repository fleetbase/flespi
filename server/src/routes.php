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
                    ['prefix' => 'v1'],
                    function ($router) {
                        $router->get('/', 'FlespiController@welcome');
                        $router->group(
                            ['prefix' => 'devices', 'middleware' => ['fleetbase.protected']],
                            function ($router) {
                                $router->post('/', 'FlespiController@createDevice');
                                $router->get('/', 'FlespiController@getAllDevices');
                                $router->get('{id}', 'FlespiController@getDeviceById');
                                $router->patch('{id}', 'FlespiController@updateDevice');
                                $router->delete('{id}', 'FlespiController@deleteDevice');
                                $router->get('{id}/messages', 'FlespiController@getMessagesDevice');
                                $router->post('send-command', 'FlespiController@sendCommand');
                                $router->get('commands/all', 'FlespiController@getAllCommandsByDeviceType');
                            }
                        );
                        $router->post('/devices/update-data', 'FlespiController@updateData');
                    }
                );
            }
        );
    }
);
