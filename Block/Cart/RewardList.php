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
     * Get the reward name with its points cost, for the reward dropdown
     *
     * Fixed-cost rewards show their cost; a flexible points reward shows the range the member can redeem, or the
     * points the member chose once it is applied. Rules stored before the cost was kept show the name only.
     *
     * @param array $rule A rule from getRedeemRules() or the rules stored on the quote
     * @return string Plain text, not escaped
     */
    public function getRewardOptionLabel(array $rule): string
    {
        $name = __((string)($rule['reward_name'] ?? ''));
        if (($rule['rule'] ?? '') === 'flexible_points_reward') {
            $chosen = $rule['points_to_be_redeemed'] ?? '';
            if (is_numeric($chosen)) {
                // Truncate like ApplyPoint::getParamsData(), so the label shows the points TrueLoyal deducts
                return (string)__('%1 – %2 points', $name, (int)$chosen);
            }
            $min = $rule['minimum_redemption_limit'] ?? '';
            $max = (int)($rule['maximum_redemption_limit'] ?? 0);
            if (!is_numeric($min)) {
                return (string)__('%1 – up to %2 points', $name, $max);
            }
            if ((int)$min === $max) {
                return (string)__('%1 – %2 points', $name, $max);
            }
            return (string)__('%1 – %2 to %3 points', $name, (int)$min, $max);
        }
        if (isset($rule['points_cost'])) {
            return (string)__('%1 – %2 points', $name, (int)$rule['points_cost']);
        }
        return (string)$name;
    }
}
