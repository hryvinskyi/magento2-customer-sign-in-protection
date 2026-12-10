<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model;

/**
 * Names the browser and the platform a user agent describes, in words a person reads
 */
interface UserAgentSummaryInterface
{
    /**
     * Summarise a user agent
     *
     * @param string $userAgent
     * @return string For example "Chrome on Windows"
     */
    public function summarise(string $userAgent): string;
}
