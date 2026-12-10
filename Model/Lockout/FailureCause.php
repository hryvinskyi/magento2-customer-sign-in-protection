<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Lockout;

use Hryvinskyi\CustomerSignInProtection\Api\LockCause;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * Remembers, for the failure the store is counting now, whether a second-step code caused it
 *
 * The platform counts a wrong password and a wrong code the same way; only the code's counter knows which one it
 * counts. A failure counted without it is a wrong password.
 */
class FailureCause implements ResetAfterRequestInterface
{
    /**
     * @var bool
     */
    private bool $secondStep = false;

    /**
     * Mark the failure counted next as a wrong second-step code
     *
     * @return void
     */
    public function markSecondStep(): void
    {
        $this->secondStep = true;
    }

    /**
     * Which failure is being counted, and forget it
     *
     * @return LockCause
     */
    public function take(): LockCause
    {
        $cause = $this->secondStep ? LockCause::SecondStep : LockCause::Password;
        $this->secondStep = false;

        return $cause;
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->secondStep = false;
    }
}
