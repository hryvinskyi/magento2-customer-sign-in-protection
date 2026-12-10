<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterface;

/**
 * Hears that an account was locked after too many failed sign-ins
 *
 * A module adds a listener to the `listeners` argument of `Model\Lockout\AccountLockListeners` in a global
 * `etc/di.xml`. A listener that throws is logged; the others still hear.
 *
 * @api
 */
interface AccountLockListenerInterface
{
    /**
     * Hear that an account was locked
     *
     * @param AccountLockInterface $lock
     * @return void
     */
    public function locked(AccountLockInterface $lock): void;
}
