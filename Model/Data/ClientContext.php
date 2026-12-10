<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Data;

use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterface;

/**
 * Where a request came from
 *
 * An empty country or city is no location.
 */
class ClientContext implements ClientContextInterface
{
    /**
     * @param string $ipAddress
     * @param string $userAgent
     * @param string $device
     * @param string|null $country
     * @param string|null $city
     */
    public function __construct(
        private readonly string $ipAddress,
        private readonly string $userAgent,
        private readonly string $device,
        private readonly ?string $country = null,
        private readonly ?string $city = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getIpAddress(): string
    {
        return $this->ipAddress;
    }

    /**
     * @inheritDoc
     */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * @inheritDoc
     */
    public function getDevice(): string
    {
        return $this->device;
    }

    /**
     * @inheritDoc
     */
    public function getCountry(): ?string
    {
        return $this->country === null || trim($this->country) === '' ? null : trim($this->country);
    }

    /**
     * @inheritDoc
     */
    public function getCity(): ?string
    {
        return $this->city === null || trim($this->city) === '' ? null : trim($this->city);
    }
}
