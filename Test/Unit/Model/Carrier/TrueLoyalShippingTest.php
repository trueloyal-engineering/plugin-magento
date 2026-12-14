<?php
declare(strict_types=1);

namespace TrueLoyal\LoyaltyRewards\Test\Unit\Model\Carrier;

use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Error;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Rate\Result;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TrueLoyal\LoyaltyRewards\Helper\Data;
use TrueLoyal\LoyaltyRewards\Model\Carrier\TrueLoyalShipping;

class TrueLoyalShippingTest extends TestCase
{
    /** @var list<object> */
    private array $appended = [];

    private function carrier(Data $helper): TrueLoyalShipping
    {
        $carrier = $this->getMockBuilder(TrueLoyalShipping::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getConfigData', 'getFinalPriceWithHandlingFee'])
            ->getMock();
        $carrier->method('getConfigData')->willReturnMap([
            ['name', 'TrueLoyal'],
            ['title', 'Free shipping'],
            ['price', '0'],
        ]);
        $carrier->method('getFinalPriceWithHandlingFee')->willReturn(0.0);

        $result = $this->getMockBuilder(Result::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['append'])
            ->getMock();
        $result->method('append')->willReturnCallback(function ($rate) use ($result) {
            $this->appended[] = $rate;
            return $result;
        });
        $method = $this->getMockBuilder(Method::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setPrice'])
            ->getMock();
        $method->method('setPrice')->willReturnSelf();
        $error = $this->getMockBuilder(Error::class)->disableOriginalConstructor()->onlyMethods([])->getMock();

        $factory = static fn (object $made): object => new class ($made) {
            public function __construct(private object $made)
            {
            }

            public function create(): object
            {
                return $this->made;
            }
        };
        $set = static function (string $class, string $property, $value) use ($carrier): void {
            (new \ReflectionProperty($class, $property))->setValue($carrier, $value);
        };
        $set(TrueLoyalShipping::class, 'helper', $helper);
        $set(TrueLoyalShipping::class, 'rateResultFactory', $factory($result));
        $set(TrueLoyalShipping::class, 'rateMethodFactory', $factory($method));
        $set(AbstractCarrier::class, '_rateErrorFactory', $factory($error));
        return $carrier;
    }

    private static function request(array $items): RateRequest
    {
        $request = new RateRequest();
        $request->setAllItems($items);
        return $request;
    }

    public function testReadsTheQuoteFromTheRequest(): void
    {
        $quote = new DataObject(['id' => 7]);
        $helper = $this->getMockBuilder(Data::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRewardRulesData', 'getFreeShippingLabel'])
            ->getMock();
        $helper->expects($this->once())->method('getRewardRulesData')->with($this->identicalTo($quote))
            ->willReturn(['rule' => 'free_shipping']);
        $helper->method('getFreeShippingLabel')->willReturn('Reward shipping');

        $this->carrier($helper)->collectRates(self::request([new DataObject(['quote' => $quote])]));

        $this->assertCount(1, $this->appended);
        $this->assertInstanceOf(Method::class, $this->appended[0]);
        $this->assertSame('trueloyalrate', $this->appended[0]->getData('method'));
        $this->assertSame('Reward shipping', $this->appended[0]->getData('method_title'));
    }

    public function testOtherRewardOnTheQuoteGivesAnError(): void
    {
        $helper = $this->getMockBuilder(Data::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRewardRulesData'])
            ->getMock();
        $helper->method('getRewardRulesData')->willReturn(['rule' => 'fixed_amount_discount']);

        $this->carrier($helper)->collectRates(
            self::request([new DataObject(['quote' => new DataObject(['id' => 7])])])
        );

        $this->assertCount(1, $this->appended);
        $this->assertInstanceOf(Error::class, $this->appended[0]);
    }

    public static function requestsWithoutQuote(): array
    {
        return [
            'no items' => [[]],
            'items not set' => [null],
            'item without a quote' => [[new DataObject()]],
            'unsaved quote' => [[new DataObject(['quote' => new DataObject()])]],
        ];
    }

    #[DataProvider('requestsWithoutQuote')]
    public function testErrorWithoutQuote(?array $items): void
    {
        $helper = $this->getMockBuilder(Data::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRewardRulesData'])
            ->getMock();
        $helper->expects($this->never())->method('getRewardRulesData');

        $request = $items === null ? new RateRequest() : self::request($items);
        $this->carrier($helper)->collectRates($request);

        $this->assertCount(1, $this->appended);
        $this->assertInstanceOf(Error::class, $this->appended[0]);
        $this->assertSame('trueloyalrate', $this->appended[0]->getData('carrier'));
    }
}
