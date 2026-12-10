<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\VerificationClaimInterface;
use Magento\Customer\Model\AuthenticationInterface;

/**
 * Counts every second-step code entered as a failed sign-in of the account before the code is checked, so wrong
 * codes lock the account as wrong passwords do; a passed check lifts the count again
 *
 * Each entry counts holding the customer's row, on top of what other requests counted: the entry that reaches the
 * store's failure limit locks the account, every later one is refused, and no more checks run than the limit allows,
 * however many requests arrive at once. The lock the entry sets is held back until the code is checked: only a wrong
 * code reports it.
 */
class SecondStepEntryCounter implements VerificationClaimInterface
{
    /**
     * @param CustomerRowLockInterface $rowLock
     * @param AccountLockStateInterface $lockState
     * @param AuthenticationInterface $authentication
     * @param FailureCause $cause
     * @param NewLocks $newLocks
     */
    public function __construct(
        private readonly CustomerRowLockInterface $rowLock,
        private readonly AccountLockStateInterface $lockState,
        private readonly AuthenticationInterface $authentication,
        private readonly FailureCause $cause,
        private readonly NewLocks $newLocks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function claim(int $customerId, int $websiteId): ?RefusalReason
    {
        try {
            return $this->rowLock->run($customerId, function () use ($customerId): ?RefusalReason {
                if ($this->lockState->lockedUntil($customerId) !== null) {
                    return RefusalReason::TooManyFailures;
                }
                $this->cause->markSecondStep();
                $this->authentication->processAuthenticationFailure($customerId);

                return null;
            });
        } catch (\Throwable $failure) {
            // A count that was rolled back set no lock.
            $this->newLocks->take($customerId);
            throw $failure;
        }
    }
}
