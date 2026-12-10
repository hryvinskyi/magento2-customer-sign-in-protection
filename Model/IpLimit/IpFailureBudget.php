<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\IpLimit;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Config\NetworkLimitSettingsInterface;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Counts the failed sign-ins of the current client's network within any hour, across every account
 *
 * Wrong passwords, unknown email addresses and wrong second-step codes all count, so one network cannot guess its
 * way through many accounts below each account's own lock. A limit of 0 is handed to the limiter as it is: the
 * limiter counts nothing for it and never reports it spent, so the website has no network limit.
 */
class IpFailureBudget
{
    private const BUCKET = 'customer_sign_in_ip';
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param ClientAddressKeyInterface $clientKeys
     * @param ClientAddressInterface $clientAddress
     * @param NetworkLimitSettingsInterface $settings
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly ClientAddressKeyInterface $clientKeys,
        private readonly ClientAddressInterface $clientAddress,
        private readonly NetworkLimitSettingsInterface $settings
    ) {
    }

    /**
     * Whether the network used up its failures on a website
     *
     * @param int $websiteId
     * @return bool
     */
    public function isSpent(int $websiteId): bool
    {
        return $this->limiter->consume($this->rule($websiteId), $this->network(), 0)->getRemaining() === 0;
    }

    /**
     * Count one failed sign-in of the network on a website
     *
     * @param int $websiteId
     * @return void
     */
    public function countFailure(int $websiteId): void
    {
        $this->limiter->consume($this->rule($websiteId), $this->network());
    }

    /**
     * The website's limit, 0 when it has none
     *
     * @param int $websiteId
     * @return RateLimitRuleInterface
     */
    private function rule(int $websiteId): RateLimitRuleInterface
    {
        return $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUCKET,
            $this->settings->ipFailuresPerHour($websiteId),
            self::WINDOW_SECONDS
        );
    }

    /**
     * The network of the current client, as the limiter keys it
     *
     * @return string
     */
    private function network(): string
    {
        return $this->clientKeys->of($this->clientAddress->current());
    }
}
