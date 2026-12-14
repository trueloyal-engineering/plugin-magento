<?php
declare(strict_types=1);

namespace TrueLoyal\LoyaltyRewards\Test\Unit\Helper;

use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use TrueLoyal\LoyaltyRewards\Helper\Config;
use TrueLoyal\LoyaltyRewards\Helper\Data;

/**
 * The reward line of order, invoice and credit memo totals (Data::getRedeemRewardDiscountData())
 */
class RedeemRewardDiscountDataTest extends TestCase
{
    private const SUBTOTAL = 200.0;

    /**
     * @param string|null $orderCopy trueloyal_order.trueloyal_reward, null when the order has no row
     * @param DataObject $cart trueloyal_quote row of the order's cart (empty when the cart is gone)
     * @return Data&MockObject
     */
    private function helper(?string $orderCopy, DataObject $cart, bool $cartRead = true): Data
    {
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getEntityId', 'getQuoteId', 'getSubtotal'])
            ->getMock();
        $order->method('getEntityId')->willReturn('42');
        $order->method('getQuoteId')->willReturn('7');
        $order->method('getSubtotal')->willReturn(self::SUBTOTAL);
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->with('42')->willReturn($order);
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(fn ($value) => htmlspecialchars((string)$value));

        $helper = $this->getMockBuilder(Data::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getTrueLoyalOrderByOrderId', 'getTrueLoyalQuoteByQuoteId'])
            ->getMock();
        $helper->method('getTrueLoyalOrderByOrderId')->with('42')
            ->willReturn(new DataObject(['trueloyal_reward' => $orderCopy]));
        $helper->expects($cartRead ? $this->atLeastOnce() : $this->never())
            ->method('getTrueLoyalQuoteByQuoteId')->with('7')->willReturn($cart);
        (new \ReflectionProperty(Config::class, 'orderRepository'))->setValue($helper, $orderRepository);
        (new \ReflectionProperty(Config::class, 'escaper'))->setValue($helper, $escaper);
        return $helper;
    }

    private static function cart(string $ruleId, array $rule): DataObject
    {
        return new DataObject([
            'redeem_reward_discount' => $ruleId,
            'reward_rules_data' => json_encode([$ruleId => $rule, 'reward_other' => ['rule' => 'free_shipping']]),
        ]);
    }

    public static function orderCopies(): array
    {
        return [
            'fixed amount' => [
                ['rule' => 'fixed_amount_discount', 'reward_value' => 10, 'reward_name' => '10 off'],
                -10,
                '10 off',
            ],
            'percentage of the subtotal' => [
                ['rule' => 'percentage_discount', 'reward_value' => '15', 'reward_name' => '15% off'],
                -30.0,
                '15% off',
            ],
            'flexible points' => [
                [
                    'rule' => 'flexible_points_reward',
                    'points_to_be_redeemed' => 500,
                    'conversion_rate' => '100',
                    'reward_name' => 'Points <b>off</b>',
                ],
                -5,
                'Points &lt;b&gt;off&lt;/b&gt;',
            ],
        ];
    }

    /**
     * The cart is gone (Magento's quote cleanup) or belongs to another website: the order's copy is enough
     */
    #[DataProvider('orderCopies')]
    public function testUsesTheOrdersCopyWithoutReadingTheCart(array $rule, float|int $value, string $label): void
    {
        $copy = json_encode($rule + ['id' => 'tx1', 'coupon_code' => 'CODE1']);
        $helper = $this->helper($copy, new DataObject(), false);

        $this->assertEquals(
            ['status' => true, 'value' => $value, 'label' => $label],
            $helper->getRedeemRewardDiscountData('42')
        );
    }

    public function testOrdersCopyWinsOverTheCart(): void
    {
        $copy = json_encode(['rule' => 'fixed_amount_discount', 'reward_value' => 10, 'reward_name' => 'Copy']);
        $cart = self::cart('reward_1', ['rule' => 'fixed_amount_discount', 'reward_value' => 99, 'reward_name' => 'Cart']);
        $helper = $this->helper($copy, $cart, false);

        $this->assertEquals(
            ['status' => true, 'value' => -10, 'label' => 'Copy'],
            $helper->getRedeemRewardDiscountData('42')
        );
    }

    public static function oldOrders(): array
    {
        return [
            'copy is {}' => ['{}'],
            'copy is []' => ['[]'],
            'no copy row' => [null],
        ];
    }

    /**
     * Orders placed before the copy existed: read the cart's rule by the order's quote ID
     */
    #[DataProvider('oldOrders')]
    public function testFallsBackToTheCartForOldOrders(?string $copy): void
    {
        $cart = self::cart('reward_1', ['rule' => 'fixed_amount_discount', 'reward_value' => 12, 'reward_name' => 'Cart']);
        $helper = $this->helper($copy, $cart);

        $this->assertEquals(
            ['status' => true, 'value' => -12, 'label' => 'Cart'],
            $helper->getRedeemRewardDiscountData('42')
        );
    }

    public static function noLine(): array
    {
        $gone = new DataObject();
        return [
            'old order, cart gone' => ['{}', $gone],
            'old order, no reward on the cart' => ['{}', new DataObject(['redeem_reward_discount' => ''])],
            'old order, rule missing from the cart' => ['{}', self::cart('reward_1', [])],
            'free shipping reward' => ['{"rule":"free_shipping","reward_name":"Ship"}', $gone],
            'gift reward' => ['{"rule":"product_redemption","reward_name":"Gift"}', $gone],
            'flexible points without a conversion rate' => [
                '{"rule":"flexible_points_reward","points_to_be_redeemed":5,"conversion_rate":""}',
                $gone,
            ],
        ];
    }

    #[DataProvider('noLine')]
    public function testNoLine(string $copy, DataObject $cart): void
    {
        $helper = $this->helper($copy, $cart, str_contains($copy, '{}'));

        $this->assertEquals(
            ['status' => false, 'value' => '', 'label' => ''],
            $helper->getRedeemRewardDiscountData('42')
        );
    }
}
