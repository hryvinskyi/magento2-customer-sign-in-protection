<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Recipients;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Api\AlertRecipientSourceInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Config\AlertSettingsInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * The security team of the customer's website (**Security Team Emails**) reads every kind of alert
 */
class TeamRecipients implements AlertRecipientSourceInterface
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param AlertSettingsInterface $settings
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly AlertSettingsInterface $settings
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws LocalizedException
     */
    public function recipientsFor(AlertKind $kind, int $customerId): array
    {
        return $this->settings->teamRecipients((int)$this->customers->getById($customerId)->getWebsiteId());
    }
}
