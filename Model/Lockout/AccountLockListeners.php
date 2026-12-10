<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInProtection\Api\AccountLockListenerInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterface;
use Psr\Log\LoggerInterface;

/**
 * Tells every lock listener of the store, in the pool's order; a listener that throws is logged and the next one
 * still hears
 */
class AccountLockListeners implements AccountLockListenerInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $listeners
     * @phpstan-param array<string, AccountLockListenerInterface> $listeners
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $listeners = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function locked(AccountLockInterface $lock): void
    {
        foreach ($this->listeners as $code => $listener) {
            try {
                $listener->locked($lock);
            } catch (\Throwable $failure) {
                $this->logger->error('An account lock listener failed.', [
                    'listener' => $code,
                    'exception' => $failure,
                ]);
            }
        }
    }
}
