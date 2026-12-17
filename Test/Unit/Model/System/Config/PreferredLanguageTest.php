<?php

namespace TrueLoyal\LoyaltyRewards\Test\Unit\Model\System\Config;

use PHPUnit\Framework\TestCase;
use TrueLoyal\LoyaltyRewards\Model\System\Config\PreferredLanguage;

class PreferredLanguageTest extends TestCase
{
    public function testOffersTheBuiltInLanguagesHebrewAndTwentyCustomSlots(): void
    {
        $values = array_column((new PreferredLanguage())->toOptionArray(), 'value');

        foreach (['english', 'hebrew', 'custom language one', 'custom language fourteen',
            'custom language fifteen', 'custom language twenty'] as $slot) {
            $this->assertContains($slot, $values);
        }
        $this->assertCount(28, $values);
        $this->assertSame(count($values), count(array_unique($values)));
    }
}
