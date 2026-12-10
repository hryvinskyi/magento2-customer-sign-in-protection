<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Plugin;

use Hryvinskyi\CustomerSignInProtection\Api\AccountLockListenerInterface;
use Hryvinskyi\CustomerSignInProtection\Api\ClientContextProviderInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterfaceFactory;
use Hryvinskyi\CustomerSignInProtection\Api\LockCause;
use Hryvinskyi\CustomerSignInProtection\Model\Lockout\AccountLockStateInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Lockout\CustomerRowLockInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Lockout\FailureCause;
use Hryvinskyi\CustomerSignInProtection\Model\Lockout\NewLocks;
use Magento\Customer\Model\AuthenticationInterface;

/**
 * Notes when a counted failure locks an account that was not locked before it, and reports a wrong password's lock
 * once its count has committed
 *
 * Wraps the platform's failure count, which a wrong password and a wrong second-step code both go through. A wrong
 * password counts holding the customer's row, on top of what other requests counted, so of the failures that arrive
 * together exactly one finds the account unlocked and then locked, and the lock is reported once. A second-step code
 * counts inside its own claim, which holds the row already; its lock waits for the code's check.
 */
class RecordLock
{
    /**
     * @param AccountLockStateInterface $lockState
     * @param FailureCause $cause
     * @param ClientContextProviderInterface $clients
     * @param AccountLockInterfaceFactory $locks
     * @param CustomerRowLockInterface $rowLock
     * @param NewLocks $newLocks
     * @param AccountLockListenerInterface $listeners
     */
    public function __construct(
        private readonly AccountLockStateInterface $lockState,
        private readonly FailureCause $cause,
        private readonly ClientContextProviderInterface $clients,
        private readonly AccountLockInterfaceFactory $locks,
        private readonly CustomerRowLockInterface $rowLock,
        private readonly NewLocks $newLocks,
        private readonly AccountLockListenerInterface $listeners
    ) {
    }

    /**
     * Count the failure, and note the lock it sets
     *
     * @param AuthenticationInterface $subject
     * @param callable $proceed
     * @param int|string $customerId
     * @return mixed
     * @throws \Throwable What the count threw, after its rollback
     */
    public function aroundProcessAuthenticationFailure(
        AuthenticationInterface $subject,
        callable $proceed,
        $customerId
    ): mixed {
        $id = (int)$customerId;
        $cause = $this->cause->take();
        if ($cause === LockCause::SecondStep) {
            return $this->countAndNote($id, $cause, $proceed, $customerId);
        }

        try {
            $result = $this->rowLock->run(
                $id,
                fn (): mixed => $this->countAndNote($id, $cause, $proceed, $customerId)
            );
        } catch (\Throwable $failure) {
            // A count that was rolled back set no lock.
            $this->newLocks->take($id);
            throw $failure;
        }
        $lock = $this->newLocks->take($id);
        if ($lock !== null) {
            $this->listeners->locked($lock);
        }

        return $result;
    }

    /**
     * Count the failure, and hold the lock it sets for whoever reports it
     *
     * @param int $id
     * @param LockCause $cause
     * @param callable $proceed
     * @param int|string $customerId
     * @return mixed
     */
    private function countAndNote(int $id, LockCause $cause, callable $proceed, int|string $customerId): mixed
    {
        $lockedBefore = $this->lockState->lockedUntil($id) !== null;
        $result = $proceed($customerId);
        $lockedUntil = $this->lockState->lockedUntil($id);
        if (!$lockedBefore && $lockedUntil !== null) {
            $this->newLocks->hold($this->locks->create([
                'customerId' => $id,
                'cause' => $cause,
                'lockedUntil' => $lockedUntil,
                'client' => $this->clients->current(),
            ]));
        }

        return $result;
    }
}
