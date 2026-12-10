<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

use Magento\Store\Model\ScopeInterface;

/**
 * Reads **Failed Sign-ins per Network per Hour**; 0 is no limit, and a value that is not a whole number of 0 or more
 * gives the shipped limit
 */
class NetworkLimitSettings implements NetworkLimitSettingsInterface
{
    private const DEFAULT_IP_FAILURES_PER_HOUR = 30;
    private const NO_LIMIT = 0;

    /**
     * @param ProtectionGroupValues $values
     */
    public function __construct(private readonly ProtectionGroupValues $values)
    {
    }

    /**
     * @inheritDoc
     */
    public function ipFailuresPerHour(int $websiteId): int
    {
        return $this->values->wholeNumber(
            'ip_failures_per_hour',
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId,
            self::NO_LIMIT,
            self::DEFAULT_IP_FAILURES_PER_HOUR
        );
    }
}
