<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterface;

/**
 * Describes the client of the current request
 *
 * @api
 */
interface ClientContextProviderInterface
{
    /**
     * Describe the client of the current request
     *
     * @return ClientContextInterface
     */
    public function current(): ClientContextInterface;
}
