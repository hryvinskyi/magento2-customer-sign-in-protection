<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;

/**
 * The settings of the security alerts: whether a website sends them, who reads them, and how they are mailed
 */
interface AlertSettingsInterface
{
    /**
     * Whether security alerts are sent about the customers of a website
     *
     * @param int $websiteId
     * @return bool
     */
    public function alertsEnabled(int $websiteId): bool;

    /**
     * The addresses that read every security alert about the customers of a website
     *
     * @param int $websiteId
     * @return array
     * @phpstan-return list<string>
     */
    public function teamRecipients(int $websiteId): array;

    /**
     * The sender identity of the alerts
     *
     * @param int $storeId
     * @return string
     */
    public function senderIdentity(int $storeId): string;

    /**
     * The e-mail template of one kind of alert
     *
     * @param AlertKind $kind
     * @param int $storeId
     * @return string
     */
    public function template(AlertKind $kind, int $storeId): string;
}
