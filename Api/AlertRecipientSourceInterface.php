<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

/**
 * Names who reads one kind of security alert about one customer
 *
 * A module adds a source to the `sources` argument of `Model\AlertRecipients` in a global `etc/di.xml`; every
 * source's addresses are told, each address once.
 *
 * @api
 */
interface AlertRecipientSourceInterface
{
    /**
     * The addresses to tell
     *
     * @param AlertKind $kind
     * @param int $customerId
     * @return array
     * @phpstan-return list<string>
     */
    public function recipientsFor(AlertKind $kind, int $customerId): array;
}
