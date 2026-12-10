<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model\IpLimit;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Config\NetworkLimitSettingsInterface;
use Hryvinskyi\CustomerSignInProtection\Model\IpLimit\IpFailureBudget;
use Hryvinskyi\RateLimit\Api\ClientAddressKeyInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitDecisionInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A network is shut out once its failed sign-ins reach the website's hourly limit, and not before; a website whose
 * limit is 0 hands the limiter that 0, which the limiter answers as no limit, so no network is shut out
 */
class IpFailureBudgetTest extends TestCase
{
    /**
     * @param int $limit
     * @param int $failures
     * @param bool $spent
     * @return void
     */
    #[DataProvider('budgets')]
    public function testTheNetworkIsShutOutOnceItsFailuresReachTheLimit(int $limit, int $failures, bool $spent): void
    {
        $budget = new IpFailureBudget(
            $this->limiter(),
            $this->rules(),
            $this->keys(),
            $this->address('198.51.100.7'),
            $this->settings($limit)
        );

        for ($failure = 1; $failure <= $failures; $failure++) {
            $budget->countFailure(1);
        }

        self::assertSame($spent, $budget->isSpent(1));
    }

    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function budgets(): array
    {
        return [
            'a limit of 0 reaches the limiter as 0, however many failures' => [0, 5, false],
            'one failure short of the limit' => [2, 1, false],
            'the failure that reaches the limit' => [2, 2, true],
        ];
    }

    /**
     * A limiter that keeps its counts in memory and keeps the limiter's published contract for a limit of 0: it
     * grants everything, counts nothing and reports nothing remaining
     *
     * @return RuleRateLimiterInterface
     */
    private function limiter(): RuleRateLimiterInterface
    {
        return new class implements RuleRateLimiterInterface {
            /**
             * @var array<string, int>
             */
            private array $counts = [];

            public function consume(
                RateLimitRuleInterface $rule,
                string $subject,
                int $requested = 1
            ): RateLimitDecisionInterface {
                if ($rule->getLimit() === 0) {
                    return $this->decision($requested, null);
                }
                $key = $rule->getBucket() . '|' . $subject;
                $used = $this->counts[$key] ?? 0;
                $granted = min($requested, $rule->getLimit() - $used);
                $this->counts[$key] = $used + $granted;

                return $this->decision($granted, $rule->getLimit() - $this->counts[$key]);
            }

            private function decision(int $granted, ?int $remaining): RateLimitDecisionInterface
            {
                return new class ($granted, $remaining) implements RateLimitDecisionInterface {
                    public function __construct(private readonly int $granted, private readonly ?int $remaining)
                    {
                    }

                    public function getGranted(): int
                    {
                        return $this->granted;
                    }

                    public function getRemaining(): ?int
                    {
                        return $this->remaining;
                    }

                    public function getRetryAfter(): int
                    {
                        return 0;
                    }
                };
            }
        };
    }

    /**
     * @return RateLimitRuleFactoryInterface
     */
    private function rules(): RateLimitRuleFactoryInterface
    {
        return new class implements RateLimitRuleFactoryInterface {
            public function create(
                string $policy,
                string $bucket,
                int $limit,
                int $windowSeconds
            ): RateLimitRuleInterface {
                return new class ($policy, $bucket, $limit, $windowSeconds) implements RateLimitRuleInterface {
                    public function __construct(
                        private readonly string $policy,
                        private readonly string $bucket,
                        private readonly int $limit,
                        private readonly int $windowSeconds
                    ) {
                    }

                    public function getPolicy(): string
                    {
                        return $this->policy;
                    }

                    public function getBucket(): string
                    {
                        return $this->bucket;
                    }

                    public function getLimit(): int
                    {
                        return $this->limit;
                    }

                    public function getWindowSeconds(): int
                    {
                        return $this->windowSeconds;
                    }
                };
            }
        };
    }

    /**
     * @return ClientAddressKeyInterface
     */
    private function keys(): ClientAddressKeyInterface
    {
        return new class implements ClientAddressKeyInterface {
            public function of(string $address): string
            {
                return $address;
            }
        };
    }

    /**
     * @param string $address
     * @return ClientAddressInterface
     */
    private function address(string $address): ClientAddressInterface
    {
        return new class ($address) implements ClientAddressInterface {
            public function __construct(private readonly string $address)
            {
            }

            public function current(): string
            {
                return $this->address;
            }
        };
    }

    /**
     * @param int $limit
     * @return NetworkLimitSettingsInterface
     */
    private function settings(int $limit): NetworkLimitSettingsInterface
    {
        return new class ($limit) implements NetworkLimitSettingsInterface {
            public function __construct(private readonly int $limit)
            {
            }

            public function ipFailuresPerHour(int $websiteId): int
            {
                return $this->limit;
            }
        };
    }
}
