<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Plugin;

use Hryvinskyi\CustomerSignInProtection\Model\IpLimit\IpFailureBudget;
use Hryvinskyi\CustomerSignInProtection\Model\IpLimit\SignInLimitedException;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Magento\Framework\Exception\State\UserLockedException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Refuses a password sign-in from a network that failed too often lately, without checking the password, and counts
 * every failed one
 *
 * An unknown email address counts as a wrong password, so guessing addresses costs as much as guessing passwords.
 * Every way to sign in with a password goes through here: the storefront, the web API token and GraphQL.
 */
class LimitPasswordByIp
{
    /**
     * @param IpFailureBudget $budget
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly IpFailureBudget $budget,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * Check the network's failures, then the password
     *
     * @param AccountManagementInterface $subject
     * @param callable $proceed
     * @param string $username
     * @param string $password
     * @return mixed The customer, as the platform answers it
     * @throws SignInLimitedException
     */
    public function aroundAuthenticate(
        AccountManagementInterface $subject,
        callable $proceed,
        $username,
        $password
    ): mixed {
        $websiteId = (int)$this->stores->getWebsite()->getId();
        if ($this->budget->isSpent($websiteId)) {
            throw new SignInLimitedException(
                __('Too many failed sign-ins came from your network. Try again later.')
            );
        }
        try {
            return $proceed($username, $password);
        } catch (InvalidEmailOrPasswordException | UserLockedException $failure) {
            $this->budget->countFailure($websiteId);
            throw $failure;
        }
    }
}
