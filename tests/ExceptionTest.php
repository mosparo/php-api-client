<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class ExceptionTest extends TestCase
{
    public function testException()
    {
        $debugInformation = ['hash' => '123'];
        $exception = new Exception('General exception occurred', 0, null, $debugInformation);

        $this->assertEquals($debugInformation, $exception->getDebugInformation());
    }
}
