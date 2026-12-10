<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Hryvinskyi\CustomerSignInProtection\Api\AccountLockListenerInterface;
use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Api\Data\AccountLockInterface;
use Hryvinskyi\CustomerSignInProtection\Api\LockCause;
use Magento\Framework\Phrase;

/**
 * Tells the store's staff that an account was locked, by which failure and until when
 */
class AccountLockAlert implements AccountLockListenerInterface
{
    private const TIME_FORMAT = 'Y-m-d H:i T';

    /**
     * @param AlertMailerInterface $mailer
     */
    public function __construct(private readonly AlertMailerInterface $mailer)
    {
    }

    /**
     * @inheritDoc
     */
    public function locked(AccountLockInterface $lock): void
    {
        $this->mailer->send(AlertKind::AccountLocked, $lock->getCustomerId(), fn (): array => [
            'cause' => (string)$this->cause($lock->getCause()),
            'locked_until_utc' => $lock->getLockedUntil()->format(self::TIME_FORMAT),
        ]);
    }

    /**
     * Which failure locked the account, in words
     *
     * @param LockCause $cause
     * @return Phrase
     */
    private function cause(LockCause $cause): Phrase
    {
        return match ($cause) {
            LockCause::Password => __('Wrong passwords'),
            LockCause::SecondStep => __('Wrong second-step codes'),
        };
    }
}
