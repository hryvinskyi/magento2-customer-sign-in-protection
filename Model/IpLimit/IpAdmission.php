<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\IpLimit;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;

/**
 * A network that failed too often lately checks no second-step code, and is told its network is the reason
 */
class IpAdmission implements VerificationAdmissionInterface
{
    /**
     * @param IpFailureBudget $budget
     */
    public function __construct(private readonly IpFailureBudget $budget)
    {
    }

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId, int $websiteId): ?RefusalReason
    {
        return $this->budget->isSpent($websiteId) ? RefusalReason::NetworkLimited : null;
    }
}
