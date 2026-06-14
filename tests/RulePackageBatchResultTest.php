<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class RulePackageBatchResultTest extends TestCase
{
    public function testRulePackageBatchResult()
    {
        $errors = [['error' => 'Rule item 123 not found.']];
        $rulePackageBatchResult = new RulePackageBatchResult(true, $errors);

        $this->assertTrue($rulePackageBatchResult->isSuccessful());
        $this->assertEquals($errors, $rulePackageBatchResult->getErrors());
    }
}
