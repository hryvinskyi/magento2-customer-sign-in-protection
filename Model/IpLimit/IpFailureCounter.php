<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\IpLimit;

use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;

/**
 * A wrong second-step code counts against the network it came from; a passed step gives nothing back
 */
class IpFailureCounter implements SecondStepFailedListenerInterface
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
    public function failed(int $customerId, int $websiteId): void
    {
        $this->budget->countFailure($websiteId);
    }
}
