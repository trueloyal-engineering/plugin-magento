<?php

namespace TrueLoyal\LoyaltyRewards\Model\System\Config;

use Magento\Framework\Data\OptionSourceInterface;

class PreferredLanguage implements OptionSourceInterface
{
    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '',                      'label' => __(' ')],
            ['value' => 'english',               'label' => __('English')],
            ['value' => 'arabic',                'label' => __('Arabic')],
            ['value' => 'french',                'label' => __('French')],
            ['value' => 'german',                'label' => __('German')],
            ['value' => 'italian',               'label' => __('Italian')],
            ['value' => 'spanish',               'label' => __('Spanish')],
            ['value' => 'hebrew',                'label' => __('Hebrew')],
            ['value' => 'custom language one',   'label' => __('Custom Language One')],
            ['value' => 'custom language two',   'label' => __('Custom Language Two')],
            ['value' => 'custom language three', 'label' => __('Custom Language Three')],
            ['value' => 'custom language four',  'label' => __('Custom Language Four')],
            ['value' => 'custom language five',  'label' => __('Custom Language Five')],
            ['value' => 'custom language six',  'label' => __('Custom Language Six')],
            ['value' => 'custom language seven',  'label' => __('Custom Language Seven')],
            ['value' => 'custom language eight',  'label' => __('Custom Language Eight')],
            ['value' => 'custom language nine',  'label' => __('Custom Language Nine')],
            ['value' => 'custom language ten',  'label' => __('Custom Language Ten')],
            ['value' => 'custom language eleven',  'label' => __('Custom Language Eleven')],
            ['value' => 'custom language twelve',  'label' => __('Custom Language Twelve')],
            ['value' => 'custom language thirteen',  'label' => __('Custom Language Thirteen')],
            ['value' => 'custom language fourteen',  'label' => __('Custom Language Fourteen')],
            ['value' => 'custom language fifteen',  'label' => __('Custom Language Fifteen')],
            ['value' => 'custom language sixteen',  'label' => __('Custom Language Sixteen')],
            ['value' => 'custom language seventeen',  'label' => __('Custom Language Seventeen')],
            ['value' => 'custom language eighteen',  'label' => __('Custom Language Eighteen')],
            ['value' => 'custom language nineteen',  'label' => __('Custom Language Nineteen')],
            ['value' => 'custom language twenty',  'label' => __('Custom Language Twenty')],
            ['value' => 'custom language twenty-one',  'label' => __('Custom Language Twenty One')],
            ['value' => 'custom language twenty-two',  'label' => __('Custom Language Twenty Two')],
            ['value' => 'custom language twenty-three',  'label' => __('Custom Language Twenty Three')],
            ['value' => 'custom language twenty-four',  'label' => __('Custom Language Twenty Four')],
            ['value' => 'custom language twenty-five',  'label' => __('Custom Language Twenty Five')],
            ['value' => 'custom language twenty-six',  'label' => __('Custom Language Twenty Six')],
            ['value' => 'custom language twenty-seven',  'label' => __('Custom Language Twenty Seven')],
            ['value' => 'custom language twenty-eight',  'label' => __('Custom Language Twenty Eight')],
            ['value' => 'custom language twenty-nine',  'label' => __('Custom Language Twenty Nine')],
            ['value' => 'custom language thirty',  'label' => __('Custom Language Thirty')],
            ['value' => 'custom language thirty-one',  'label' => __('Custom Language Thirty One')],
            ['value' => 'custom language thirty-two',  'label' => __('Custom Language Thirty Two')],
            ['value' => 'custom language thirty-three',  'label' => __('Custom Language Thirty Three')],
            ['value' => 'custom language thirty-four',  'label' => __('Custom Language Thirty Four')],
        ];
    }
}
