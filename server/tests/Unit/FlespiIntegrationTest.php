<?php

namespace Fleetbase\Flespi\Tests\Unit;

use Fleetbase\Flespi\Support\FlespiIntegration;
use PHPUnit\Framework\TestCase;

class FlespiIntegrationTest extends TestCase
{
    public function testService()
    {
        FlespiIntegration::$base_url     = 'test';
        FlespiIntegration::$access_token = '123';

        $this->assertEquals(FlespiIntegration::$base_url, 'test');
        $this->assertEquals(FlespiIntegration::$access_token, '123');
    }
}
