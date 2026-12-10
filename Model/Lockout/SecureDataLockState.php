<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads the lock from the customer's secure data, where the store's failure count writes it
 *
 * The platform's own lock check reads the customer the request loaded first, which a failure counted later in the
 * same request does not update; the secure data is what the count writes.
 */
class SecureDataLockState implements AccountLockStateInterface
{
    /**
     * @param CustomerRegistry $registry
     * @param UtcClockInterface $clock
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly CustomerRegistry $registry,
        private readonly UtcClockInterface $clock,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function lockedUntil(int $customerId): ?\DateTimeImmutable
    {
        try {
            $expires = $this->registry->retrieveSecureData($customerId)->getData('lock_expires');
        } catch (NoSuchEntityException) {
            return null;
        }
        if (!is_string($expires) || $expires === '') {
            return null;
        }
        // The platform writes the end of the lock in UTC, without a zone.
        $until = $this->dates->create(['datetime' => $expires . ' UTC']);

        return $until > $this->clock->now() ? $until : null;
    }
}
