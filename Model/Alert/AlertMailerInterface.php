<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;

/**
 * Tells the readers of one kind of alert about one customer
 */
interface AlertMailerInterface
{
    /**
     * Send the alert, when the customer's website sends alerts and somebody reads them
     *
     * @param AlertKind $kind
     * @param int $customerId
     * @param callable $variables Builds what the alert says beyond the customer, the client and the time; called
     *     while the alert's store view is emulated, so its words are in that store view's language
     * @phpstan-param callable(): array<string, string|array<string, string>> $variables An array value is a list of
     *     label => value lines
     * @return void
     */
    public function send(AlertKind $kind, int $customerId, callable $variables): void;
}
