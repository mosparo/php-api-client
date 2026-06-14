<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class RulePackageImportResultTest extends TestCase
{
    public function testRulePackageImportResult()
    {
        $rulePackageImportResult = new RulePackageImportResult(true, false);

        $this->assertTrue($rulePackageImportResult->isSuccessful());
        $this->assertFalse($rulePackageImportResult->isHashValidated());
    }
}
