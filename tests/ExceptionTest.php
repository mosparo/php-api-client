<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class ExceptionTest extends TestCase
{
    public function testException()
    {
        $exception = new Exception('General exception occurred', 0, null);

        $this->assertEquals('General exception occurred', $exception->getMessage());
    }
}
