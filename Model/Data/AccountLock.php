<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Data;

use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterface;
use Hryvinskyi\CustomerSignInProtection\Api\LockCause;

/**
 * An account the store just locked
 */
class AccountLock implements AccountLockInterface
{
    /**
     * @param int $customerId
     * @param LockCause $cause
     * @param \DateTimeImmutable $lockedUntil
     * @param ClientContextInterface $client
     */
    public function __construct(
        private readonly int $customerId,
        private readonly LockCause $cause,
        private readonly \DateTimeImmutable $lockedUntil,
        private readonly ClientContextInterface $client
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getCause(): LockCause
    {
        return $this->cause;
    }

    /**
     * @inheritDoc
     */
    public function getLockedUntil(): \DateTimeImmutable
    {
        return $this->lockedUntil;
    }

    /**
     * @inheritDoc
     */
    public function getClient(): ClientContextInterface
    {
        return $this->client;
    }
}
