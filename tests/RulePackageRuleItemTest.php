<?php

namespace Mosparo\ApiClient;

use PHPUnit\Framework\TestCase;

class RulePackageRuleItemTest extends TestCase
{
    public function testRulePackageRule()
    {
        $ruleItem = new RulePackageRuleItem(
            1,
            '2f51af01-ffff-4fe4-b7bb-5b41790b3a44',
            'text',
            'test word',
            5.5
        );

        $this->assertEquals(1, $ruleItem->getId());
        $this->assertEquals('2f51af01-ffff-4fe4-b7bb-5b41790b3a44', $ruleItem->getUuid());
        $this->assertEquals('text', $ruleItem->getType());
        $this->assertEquals('test word', $ruleItem->getValue());
        $this->assertEquals(5.5, $ruleItem->getRating());
    }
}
