<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Hryvinskyi\CustomerSignInProtection\Api\AccountLockListenerInterface;

/**
 * Reports the lock a second-step entry set, once its code was found wrong
 *
 * The entry is counted, and may lock the account, before its code is checked; a right code lifts the lock again, so
 * only a wrong one makes the lock final. The entry's count has committed by then, and no row is held while the lock
 * listeners run.
 */
class LockAlertOnFailure implements SecondStepFailedListenerInterface
{
    /**
     * @param NewLocks $newLocks
     * @param AccountLockListenerInterface $listeners
     */
    public function __construct(
        private readonly NewLocks $newLocks,
        private readonly AccountLockListenerInterface $listeners
    ) {
    }

    /**
     * @inheritDoc
     */
    public function failed(int $customerId, int $websiteId): void
    {
        $lock = $this->newLocks->take($customerId);
        if ($lock !== null) {
            $this->listeners->locked($lock);
        }
    }
}
