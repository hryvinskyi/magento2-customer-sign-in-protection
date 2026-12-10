<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Details;

use Hryvinskyi\CustomerSignInProtection\Api\CustomerAlertDetailsInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The customer's name, email address, website and customer group, with their id to find the account
 */
class AccountDetails implements CustomerAlertDetailsInterface
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param CustomerNameGenerationInterface $names
     * @param GroupRepositoryInterface $groups
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerNameGenerationInterface $names,
        private readonly GroupRepositoryInterface $groups,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function detailsFor(int $customerId): array
    {
        $customer = $this->customers->getById($customerId);

        return [
            (string)__('Customer') => $this->names->getCustomerName($customer),
            (string)__('Customer ID') => (string)$customerId,
            (string)__('Email') => (string)$customer->getEmail(),
            (string)__('Website') => (string)$this->stores->getWebsite((int)$customer->getWebsiteId())->getName(),
            (string)__('Customer Group') => $this->groups->getById((int)$customer->getGroupId())->getCode(),
        ];
    }
}
