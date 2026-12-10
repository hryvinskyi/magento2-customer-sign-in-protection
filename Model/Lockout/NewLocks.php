<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The locks the current request's failure counts set, until whoever reports them takes them
 *
 * A lock is reported only once it is final: a wrong password's lock once its count has committed, a second-step
 * code's lock once the code was found wrong. A lock nobody takes is forgotten with the request.
 */
class NewLocks implements ResetAfterRequestInterface
{
    /**
     * @var array<int, AccountLockInterface>
     */
    private array $locks = [];

    /**
     * Keep a lock the request set
     *
     * @param AccountLockInterface $lock
     * @return void
     */
    public function hold(AccountLockInterface $lock): void
    {
        $this->locks[$lock->getCustomerId()] = $lock;
    }

    /**
     * The lock the request set on an account, and forget it
     *
     * @param int $customerId
     * @return AccountLockInterface|null Null when the request set none
     */
    public function take(int $customerId): ?AccountLockInterface
    {
        $lock = $this->locks[$customerId] ?? null;
        unset($this->locks[$customerId]);

        return $lock;
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->locks = [];
    }
}
