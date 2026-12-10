<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Magento\Customer\Model\AuthenticationInterface;

/**
 * A sign-in that proved a second step ends the account's failure count and its lock
 *
 * A right code that was counted as the failure that reached the limit locked the account only until it was checked:
 * that lock is lifted here and never reported.
 */
class LockLifter implements SignInPassedListenerInterface
{
    /**
     * @param AuthenticationInterface $authentication
     * @param NewLocks $newLocks
     */
    public function __construct(
        private readonly AuthenticationInterface $authentication,
        private readonly NewLocks $newLocks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function passed(int $customerId, int $websiteId): void
    {
        $this->newLocks->take($customerId);
        $this->authentication->unlock($customerId);
    }
}
