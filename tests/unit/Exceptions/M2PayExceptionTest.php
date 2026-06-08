<?php

namespace M2Pay\Test;

use M2Pay\Exceptions\M2PayException;
use PHPUnit\Framework\TestCase;

final class M2PayExceptionTest extends TestCase
{
    /**
     * @test
     */
    public function buildExceptionMessage()
    {
        $exception = new M2PayException(
            'InvalidType',
            'items',
            'value must be array'
        );
        $errorType = 'InvalidType';
        $parameter = 'items';
        $message = 'value must be array';

        $expectedMessage = sprintf(
            'ERROR TYPE: %s. PARAMETER: %s. MESSAGE: %s',
            $errorType,
            $parameter,
            $message
        );
        $this->assertEquals($expectedMessage, $exception->getMessage());
    }
}
