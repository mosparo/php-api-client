<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class RulePackageRulesRuleItemsResultTest extends TestCase
{
    public function testRulePackageRulesRuleItemsResult()
    {
        $ruleItems = [
            new RulePackageRuleItem(
                1,
                '2f51af01-ffff-4fe4-b7bb-5b41790b3a44',
                'text',
                'test word',
                5.5
            )
        ];
        $rulePackageRulesRuleItemsResult = new RulePackageRulesRuleItemsResult(true, $ruleItems, 1, 5);

        $this->assertTrue($rulePackageRulesRuleItemsResult->isSuccessful());
        $this->assertEquals($ruleItems, $rulePackageRulesRuleItemsResult->getRuleItems());
        $this->assertEquals(1, $rulePackageRulesRuleItemsResult->getPage());
        $this->assertEquals(5, $rulePackageRulesRuleItemsResult->getTotalPages());
    }
}
