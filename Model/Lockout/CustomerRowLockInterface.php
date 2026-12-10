<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

/**
 * Runs work on a customer's failure count one request at a time
 *
 * The platform's count reads the number of failures and writes it back increased, so two requests counting at once
 * would each write the same number. Work run here holds the customer's row lock, and reads the customer as stored
 * under that lock rather than the copy the request loaded before it.
 */
interface CustomerRowLockInterface
{
    /**
     * Run the work holding the customer's row lock; it commits when the work returns and rolls back when it throws
     *
     * @template T
     * @param int $customerId
     * @param callable $work
     * @phpstan-param callable(): T $work
     * @return mixed What the work returned
     * @phpstan-return T
     * @throws \Throwable What the work or the database threw, after the rollback
     */
    public function run(int $customerId, callable $work): mixed;
}
