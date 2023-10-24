<?php

namespace Fleetbase\Flespi\Http\Controllers;

use Fleetbase\Flespi\Adapters\Stream;
use Fleetbase\Http\Controllers\Controller;

class StreamController extends Controller
{
    public function getPrimaryStream()
    {
        try {
            $stream = Stream::getPrimaryStream();
        } catch (\Exception $e) {
            return response()->error($e->getMessage());
        }

        return response()->json($stream);
    }
}
