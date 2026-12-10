<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model;

use Hryvinskyi\CustomerSignInProtection\Api\CustomerAlertDetailsInterface;
use Psr\Log\LoggerInterface;

/**
 * Every line the store's detail providers give, in the pool's order; a label given twice keeps its first value
 *
 * A provider that fails is logged and skipped: the alert still goes out with the other lines.
 */
class CustomerAlertDetails implements CustomerAlertDetailsInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $providers
     * @phpstan-param array<string, CustomerAlertDetailsInterface> $providers
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $providers = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function detailsFor(int $customerId): array
    {
        $details = [];
        foreach ($this->providers as $code => $provider) {
            try {
                $details += $provider->detailsFor($customerId);
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'A security alert detail provider failed.',
                    ['provider' => $code, 'exception' => $failure]
                );
            }
        }

        return $details;
    }
}
