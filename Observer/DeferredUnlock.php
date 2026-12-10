<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Observer;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Magento\Customer\Model\AuthenticationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Takes the place of the platform's unlock on a right password: it ends the failure count only for a customer who
 * has no second step
 *
 * For a customer who has one, the password is half a sign-in, and the count ends when the second step passes. A
 * right password would otherwise reset the count between batches of guessed codes, and the account would never lock.
 */
class DeferredUnlock implements ObserverInterface
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param AuthenticationInterface $authentication
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly AuthenticationInterface $authentication
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $customer = $observer->getEvent()->getData('model');
        $customerId = is_object($customer) && method_exists($customer, 'getId') ? $customer->getId() : null;
        if (!is_numeric($customerId) || $this->factors->requiresVerification((int)$customerId)) {
            return;
        }
        $this->authentication->unlock((int)$customerId);
    }
}
