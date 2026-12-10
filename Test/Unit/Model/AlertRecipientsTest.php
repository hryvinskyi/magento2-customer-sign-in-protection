<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Api\AlertRecipientSourceInterface;
use Hryvinskyi\CustomerSignInProtection\Model\AlertRecipients;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

/**
 * Every source a store adds names who reads an alert; an address two sources name is mailed once, and a source that
 * fails is logged while the others are still read
 */
class AlertRecipientsTest extends TestCase
{
    public function testJoinsTheSourcesOnceEachAndLogsTheOneThatFails(): void
    {
        $logger = new class extends AbstractLogger {
            /**
             * @var list<array<mixed>>
             */
            public array $contexts = [];

            /**
             * @param mixed $level
             * @param \Stringable|string $message
             * @param array<mixed> $context
             * @return void
             */
            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->contexts[] = $context;
            }
        };
        $recipients = new AlertRecipients($logger, [
            'team' => $this->source(['it@shop.test', 'soc@shop.test']),
            'broken' => $this->source(null),
            'manager' => $this->source(['IT@shop.test', 'manager@shop.test']),
        ]);

        self::assertSame(
            ['it@shop.test', 'soc@shop.test', 'manager@shop.test'],
            $recipients->recipientsFor(AlertKind::AccountLocked, 7)
        );
        self::assertSame(['broken'], array_column($logger->contexts, 'source'));
    }

    /**
     * A source naming these addresses, or failing when given none
     *
     * @param list<string>|null $addresses
     * @return AlertRecipientSourceInterface
     */
    private function source(?array $addresses): AlertRecipientSourceInterface
    {
        return new class ($addresses) implements AlertRecipientSourceInterface {
            /**
             * @param list<string>|null $addresses
             */
            public function __construct(private readonly ?array $addresses)
            {
            }

            /**
             * @param AlertKind $kind
             * @param int $customerId
             * @return list<string>
             */
            public function recipientsFor(AlertKind $kind, int $customerId): array
            {
                return $this->addresses ?? throw new \RuntimeException('The directory is down.');
            }
        };
    }
}
