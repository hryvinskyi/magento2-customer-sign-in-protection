<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads the location headers of the group **Protection and Alerts**, which are global
 */
class ClientHeaders implements ClientHeadersInterface
{
    /**
     * @param ProtectionGroupValues $values
     */
    public function __construct(private readonly ProtectionGroupValues $values)
    {
    }

    /**
     * @inheritDoc
     */
    public function countryHeader(): string
    {
        return trim($this->values->text('country_header', ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null));
    }

    /**
     * @inheritDoc
     */
    public function cityHeader(): string
    {
        return trim($this->values->text('city_header', ScopeConfigInterface::SCOPE_TYPE_DEFAULT, null));
    }
}
