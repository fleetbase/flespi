<?php

namespace Fleetbase\Flespi\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Fleetbase\Flespi\Support\FlespiIntegration;

class FlespiIntegrationTest extends TestCase
{
  public function testService()
  {
    FlespiIntegration::$base_url = 'test';
    FlespiIntegration::$access_token = '123';

    $this->assertEquals(FlespiIntegration::$base_url, 'test');
    $this->assertEquals(FlespiIntegration::$access_token, '123');
  }
}
