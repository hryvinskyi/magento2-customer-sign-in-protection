<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api\Data;

/**
 * Where a request came from, as a security alert describes it
 *
 * Every value but the network address is what the visitor's software or the network in front of the store says, so
 * a reader treats it as a hint.
 *
 * @api
 */
interface ClientContextInterface
{
    /**
     * Get the network address of the client, as the store resolves it
     *
     * @return string Empty when the request has none, as on the command line
     */
    public function getIpAddress(): string;

    /**
     * Get the user agent the client sent
     *
     * @return string Empty when it sent none
     */
    public function getUserAgent(): string;

    /**
     * Get the device and browser the user agent names, in words
     *
     * @return string For example "Chrome on Windows"; "Unknown device" when no rule matches
     */
    public function getDevice(): string;

    /**
     * Get the country the network in front of the store placed the client in
     *
     * @return string|null Null when the store reads no country header, or the request carried none
     */
    public function getCountry(): ?string;

    /**
     * Get the city the network in front of the store placed the client in
     *
     * @return string|null Null when the store reads no city header, or the request carried none
     */
    public function getCity(): ?string;
}
