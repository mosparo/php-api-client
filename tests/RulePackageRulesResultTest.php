<?php

namespace Mosparo\ApiClient;

use DateTime;
use PHPUnit\Framework\TestCase;

class RulePackageRulesResultTest extends TestCase
{
    public function testRulePackageRulesResult()
    {
        $rules = [
            new RulePackageRule(
                1,
                'cf164449-ffff-4312-bec0-ae551de90891',
                'word',
                'Test rule',
                'Test description',
                5,
                1.5,
                new DateTime('2026-06-01T00:00:00+02:00'),
                '/api/v1/rule-package/1/rules/1/rule-items'
            )
        ];
        $rulePackageRulesResult = new RulePackageRulesResult(true, $rules, 1, 5);

        $this->assertTrue($rulePackageRulesResult->isSuccessful());
        $this->assertEquals($rules, $rulePackageRulesResult->getRules());
        $this->assertEquals(1, $rulePackageRulesResult->getPage());
        $this->assertEquals(5, $rulePackageRulesResult->getTotalPages());
    }
}
