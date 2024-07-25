<?php

namespace Fleetbase\Flespi\Tests\Unit;

use Fleetbase\Flespi\Support\FlespiIntegration;
use PHPUnit\Framework\TestCase;

class FlespiIntegrationTest extends TestCase
{
    public function testService()
    {
        FlespiIntegration::$baseUrl     = 'test';
        FlespiIntegration::$accessToken = '123';

        $this->assertEquals(FlespiIntegration::$baseUrl, 'test');
        $this->assertEquals(FlespiIntegration::$accessToken, '123');
    }
}
