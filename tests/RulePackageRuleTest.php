<?php

namespace Mosparo\ApiClient;

use DateTime;
use PHPUnit\Framework\TestCase;

class RulePackageRuleTest extends TestCase
{
    public function testRulePackageRule()
    {
        $rule = new RulePackageRule(
            1,
            'cf164449-ffff-4312-bec0-ae551de90891',
            'word',
            'Test rule',
            'Test description',
            5,
            1.5,
            new DateTime('2026-06-01T00:00:00+02:00'),
            '/api/v1/rule-package/1/rules/1/rule-items'
        );

        $this->assertEquals(1, $rule->getId());
        $this->assertEquals('cf164449-ffff-4312-bec0-ae551de90891', $rule->getUuid());
        $this->assertEquals('word', $rule->getType());
        $this->assertEquals('Test rule', $rule->getName());
        $this->assertEquals('Test description', $rule->getDescription());
        $this->assertEquals(5, $rule->getNumberOfItems());
        $this->assertEquals(1.5, $rule->getSpamRatingFactor());
        $this->assertEquals(new DateTime('2026-06-01T00:00:00+02:00'), $rule->getUpdatedAt());
        $this->assertEquals('/api/v1/rule-package/1/rules/1/rule-items', $rule->getListRoute());
    }
}
