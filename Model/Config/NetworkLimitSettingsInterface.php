<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

/**
 * The limit on failed sign-ins of one client network
 */
interface NetworkLimitSettingsInterface
{
    /**
     * How many failed sign-ins one client network may make within any hour on a website
     *
     * @param int $websiteId
     * @return int 0 when there is no limit
     */
    public function ipFailuresPerHour(int $websiteId): int;
}
