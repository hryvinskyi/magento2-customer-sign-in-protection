<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

/**
 * The request headers in which whatever runs in front of the store sends the visitor's location
 */
interface ClientHeadersInterface
{
    /**
     * The request header that carries the client's country
     *
     * @return string Empty when none is read
     */
    public function countryHeader(): string;

    /**
     * The request header that carries the client's city
     *
     * @return string Empty when none is read
     */
    public function cityHeader(): string;
}
