<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;

/**
 * A locked account checks no second-step code until its lock ends, and the refused entry is not counted
 */
class LockAdmission implements VerificationAdmissionInterface
{
    /**
     * @param AccountLockStateInterface $lockState
     */
    public function __construct(private readonly AccountLockStateInterface $lockState)
    {
    }

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId, int $websiteId): ?RefusalReason
    {
        return $this->lockState->lockedUntil($customerId) === null ? null : RefusalReason::TooManyFailures;
    }
}
