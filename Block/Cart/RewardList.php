<?php

namespace TrueLoyal\LoyaltyRewards\Block\Cart;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\View\Element\Template;
use TrueLoyal\LoyaltyRewards\Helper\Reward;
use TrueLoyal\LoyaltyRewards\Logger\Logger as TrueLoyalLogger;

class RewardList extends Template
{
    /**
     * @var Reward
     */
    public $helper;

    /**
     * @var TrueLoyalLogger
     */
    public $logger;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * RewardList constructor.
     *
     * @param Template\Context $context
     * @param Reward $helper
     * @param CustomerSession $customerSession
     * @param TrueLoyalLogger $logger
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        Reward $helper,
        CustomerSession $customerSession,
        TrueLoyalLogger $logger,
        array $data = []
    ) {
        $this->logger = $logger;
        $this->customerSession = $customerSession;
        $this->helper = $helper;
        parent::__construct(
            $context,
            $data
        );
    }

    /**
     * Get controller action to redeem reward point
     *
     * @return string
     */
    public function getFormAction()
    {
        return $this->getUrl('loyaltyRewards/loyaltyrewards/applyPoint', ['_secure' => true]);
    }

    /**
     * Check applied rule can be canceled or not
     *
     * @return bool
     */
    public function canCancelRedeem()
    {
        $quote = $this->helper->getQuote();
        $trueloyalQuote = $this->helper->getTrueLoyalQuoteByQuoteId($quote->getId());
        if (!empty($trueloyalQuote->getRewardRulesData() && !empty($trueloyalQuote->getRedeemRewardDiscount()))) {
            return true;
        }
        return false;
    }

    /**
     * Get available reward points
     *
     * @return mixed
     */

    public function getRewardPoints()
    {
        return $this->helper->getRewardPoints();
    }

    /**
     * Get reward point rules
     *
     * @return array
     */
    public function getRedeemRules()
    {
        return $this->helper->getRedeemRules();
    }

    /**
     * Get Customer Email
     *
     * @return string
     */
    public function getCustomerEmail()
    {
        return $this->customerSession->getCustomer()->getEmail();
    }

    /**
     * Get Reward Rules Data
     *
     * @param mixed $quote
     * @param mixed $redeemReward
     * @return mixed
     */
    public function getRewardRulesData($quote, $redeemReward)
    {
        return $this->helper->getRewardRulesData($quote, $redeemReward);
    }

    /**
     * @var \NumberFormatter[]|false[] Formatter per locale; false when intl can't build one
     */
    private $pointsFormatters = [];

    /**
     * Get the reward name with its points cost, for the reward dropdown
     *
     * Fixed-cost rewards show their cost; a flexible points reward shows the range the member can redeem, or the
     * points the member chose once it is applied. Rules stored before the cost was kept show the name only.
     * The store view's "Reward option text" ({{REWARD_NAME}}, {{POINTS}}) replaces the default wording when set.
     * Points are formatted for the store view's locale.
     *
     * @param array $rule A rule from getRedeemRules() or the rules stored on the quote
     * @return string Plain text, not escaped
     */
    public function getRewardOptionLabel(array $rule): string
    {
        $name = (string)__((string)($rule['reward_name'] ?? ''));
        $points = $this->getRewardCostPoints($rule);
        if ($points === null) {
            return $name;
        }
        [$kind, $first, $second] = $points + [null, null, null];

        $template = $this->helper->getRewardOptionTemplate();
        if (str_contains($template, '{{REWARD_NAME}}')) {
            $pointsText = match ($kind) {
                'up_to' => (string)__('up to %1', $first),
                'range' => (string)__('%1 to %2', $first, $second),
                default => $first,
            };
            return str_replace(['{{REWARD_NAME}}', '{{POINTS}}'], [$name, $pointsText], $template);
        }

        return (string)match ($kind) {
            'up_to' => __('%1 – up to %2 points', $name, $first),
            'range' => __('%1 – %2 to %3 points', $name, $first, $second),
            default => __('%1 – %2 points', $name, $first),
        };
    }

    /**
     * Get the points a reward costs, formatted: ['single', n], ['up_to', max] or ['range', min, max]
     *
     * @param array $rule
     * @return array|null Null when the rule has no known cost
     */
    private function getRewardCostPoints(array $rule): ?array
    {
        if (($rule['rule'] ?? '') === 'flexible_points_reward') {
            $chosen = $rule['points_to_be_redeemed'] ?? '';
            if (is_numeric($chosen)) {
                // Truncate like ApplyPoint::getParamsData(), so the label shows the points TrueLoyal deducts
                return ['single', $this->formatPoints((int)$chosen)];
            }
            $min = $rule['minimum_redemption_limit'] ?? '';
            $max = (int)($rule['maximum_redemption_limit'] ?? 0);
            if (!is_numeric($min)) {
                return ['up_to', $this->formatPoints($max)];
            }
            if ((int)$min === $max) {
                return ['single', $this->formatPoints($max)];
            }
            return ['range', $this->formatPoints((int)$min), $this->formatPoints($max)];
        }
        if (isset($rule['points_cost'])) {
            return ['single', $this->formatPoints((int)$rule['points_cost'])];
        }
        return null;
    }

    /**
     * Format whole points for the store view's locale, e.g. 1,500 for en_US and 1.500 for de_DE
     *
     * Digits are always Western (0-9), also for locales such as ar_SA that default to other digits, so points
     * read the same as the rest of the reward texts and the numbers members type into the points field.
     *
     * @param int $points
     * @return string
     */
    public function formatPoints(int $points): string
    {
        $locale = $this->helper->getStoreLocale() ?: 'en_US';
        if (!array_key_exists($locale, $this->pointsFormatters)) {
            $formatter = class_exists(\NumberFormatter::class)
                ? \NumberFormatter::create(strtok($locale, '@') . '@numbers=latn', \NumberFormatter::DECIMAL)
                : null;
            if ($formatter) {
                $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 0);
            }
            $this->pointsFormatters[$locale] = $formatter ?: false;
        }
        $formatter = $this->pointsFormatters[$locale];
        $formatted = $formatter ? $formatter->format($points) : false;
        return $formatted === false ? (string)$points : $formatted;
    }
}
