<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Api\AlertRecipientSourceInterface;
use Psr\Log\LoggerInterface;

/**
 * Everyone the store's recipient sources name, each address once whatever its letter case
 *
 * A source that fails is logged and skipped: the others are still told.
 */
class AlertRecipients implements AlertRecipientSourceInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $sources
     * @phpstan-param array<string, AlertRecipientSourceInterface> $sources
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $sources = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function recipientsFor(AlertKind $kind, int $customerId): array
    {
        $recipients = [];
        foreach ($this->sources as $code => $source) {
            try {
                foreach ($source->recipientsFor($kind, $customerId) as $address) {
                    $recipients[mb_strtolower($address)] ??= $address;
                }
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'A security alert recipient source failed.',
                    ['source' => $code, 'exception' => $failure]
                );
            }
        }

        return array_values($recipients);
    }
}
