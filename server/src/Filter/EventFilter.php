<?php

namespace Fleetbase\FleetOps\Http\Filter;

use Fleetbase\Flespi\Support\Utils;
use Fleetbase\Http\Filter\Filter;

class EventFilter extends Filter
{
    public function createdAt($createdAt)
    {
        $createdAt = Utils::dateRange($createdAt);

        if (is_array($createdAt)) {
            $this->builder->whereBetween('created_at', $createdAt);
        } else {
            $this->builder->whereDate('created_at', $createdAt);
        }
    }
}
