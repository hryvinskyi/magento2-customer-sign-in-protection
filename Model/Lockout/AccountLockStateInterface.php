<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

/**
 * Tells until when an account is locked, as the request last wrote it
 */
interface AccountLockStateInterface
{
    /**
     * Until when the account is locked
     *
     * @param int $customerId
     * @return \DateTimeImmutable|null UTC; null when it is not locked, or the lock has ended
     */
    public function lockedUntil(int $customerId): ?\DateTimeImmutable;
}
