<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

/**
 * Describes a customer in a security alert
 *
 * A module adds a provider to the `providers` argument of `Model\CustomerAlertDetails` in a global `etc/di.xml`
 * (a company, an account manager); the alert lists every provider's lines in the pool's order.
 *
 * @api
 */
interface CustomerAlertDetailsInterface
{
    /**
     * The lines that describe the customer
     *
     * @param int $customerId
     * @return array Label => value, both in the words the alert's reader reads
     * @phpstan-return array<string, string>
     */
    public function detailsFor(int $customerId): array;
}
