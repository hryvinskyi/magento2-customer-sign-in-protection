<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api\Data;

use Hryvinskyi\CustomerSignInProtection\Api\LockCause;

/**
 * An account the store just locked after too many failed sign-ins
 *
 * @api
 */
interface AccountLockInterface
{
    /**
     * Get the locked customer
     *
     * @return int
     */
    public function getCustomerId(): int;

    /**
     * Get which failure locked the account
     *
     * @return LockCause
     */
    public function getCause(): LockCause;

    /**
     * Get when the lock ends
     *
     * @return \DateTimeImmutable UTC
     */
    public function getLockedUntil(): \DateTimeImmutable;

    /**
     * Get the client whose failure locked the account
     *
     * @return ClientContextInterface
     */
    public function getClient(): ClientContextInterface;
}
