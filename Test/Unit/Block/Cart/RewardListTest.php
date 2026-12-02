<?php
declare(strict_types=1);

namespace TrueLoyal\LoyaltyRewards\Test\Unit\Block\Cart;

use Magento\Framework\Phrase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TrueLoyal\LoyaltyRewards\Block\Cart\RewardList;

/**
 * The cart reward dropdown shows each reward with its points cost, before and after it is applied
 */
class RewardListTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!function_exists('__')) {
            require_once dirname((new \ReflectionClass(Phrase::class))->getFileName()) . '/Phrase/__.php';
        }
    }

    private function block(): RewardList
    {
        return (new \ReflectionClass(RewardList::class))->newInstanceWithoutConstructor();
    }

    public static function rules(): array
    {
        $flexible = [
            'rule' => 'flexible_points_reward',
            'reward_id' => 'rwd_flex',
            'reward_name' => 'Flexible reward',
            'points_cost' => 0,
            'conversion_rate' => 100,
        ];
        return [
            'gift' => [
                ['rule' => 'product_redemption', 'reward_name' => 'Gift 5', 'points_cost' => 10],
                'Gift 5 – 10 points',
            ],
            'fixed amount' => [
                ['rule' => 'fixed_amount_discount', 'reward_name' => '$1 Off', 'points_cost' => 10],
                '$1 Off – 10 points',
            ],
            'free shipping' => [
                ['rule' => 'free_shipping', 'reward_name' => 'Free shipping', 'points_cost' => 150],
                'Free shipping – 150 points',
            ],
            'flexible range' => [
                $flexible + ['minimum_redemption_limit' => 50, 'maximum_redemption_limit' => 400],
                'Flexible reward – 50 to 400 points',
            ],
            'flexible without a minimum' => [
                $flexible + ['minimum_redemption_limit' => '', 'maximum_redemption_limit' => 400],
                'Flexible reward – up to 400 points',
            ],
            'flexible with minimum equal to maximum' => [
                $flexible + ['minimum_redemption_limit' => 400, 'maximum_redemption_limit' => 400],
                'Flexible reward – 400 points',
            ],
            'applied flexible' => [
                $flexible + [
                    'id' => 'tx_1',
                    'minimum_redemption_limit' => 1,
                    'maximum_redemption_limit' => 1000,
                    'points_to_be_redeemed' => 250,
                ],
                'Flexible reward – 250 points',
            ],
            'applied flexible, float points' => [
                $flexible + [
                    'minimum_redemption_limit' => 1,
                    'maximum_redemption_limit' => 1000,
                    'points_to_be_redeemed' => 250.0,
                ],
                'Flexible reward – 250 points',
            ],
            'applied flexible, fractional points from the subtotal cap' => [
                $flexible + [
                    'minimum_redemption_limit' => 1,
                    'maximum_redemption_limit' => 1000,
                    'points_to_be_redeemed' => 129.9,
                ],
                'Flexible reward – 129 points',
            ],
            'applied flexible, fractional points stored as a string' => [
                $flexible + [
                    'minimum_redemption_limit' => 1,
                    'maximum_redemption_limit' => 1000,
                    'points_to_be_redeemed' => '129.9',
                ],
                'Flexible reward – 129 points',
            ],
            'applied fixed' => [
                [
                    'rule' => 'fixed_amount_discount',
                    'reward_id' => 'rwd_fixed',
                    'id' => 'tx_2',
                    'coupon_code' => '1$REWARD_38',
                    'reward_name' => '$1 Off',
                    'points_cost' => 10,
                ],
                '$1 Off – 10 points',
            ],
            'applied before the upgrade' => [
                ['rule' => 'percentage_discount', 'reward_id' => 'rwd_pct', 'id' => 'tx_3', 'reward_name' => '10% off'],
                '10% off',
            ],
        ];
    }

    #[DataProvider('rules')]
    public function testRewardOptionLabelShowsThePointsCost(array $rule, string $expected): void
    {
        $this->assertSame($expected, $this->block()->getRewardOptionLabel($rule));
    }
}
