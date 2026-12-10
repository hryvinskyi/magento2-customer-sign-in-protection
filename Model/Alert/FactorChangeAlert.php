<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;

/**
 * Tells the store's staff about every sign-in method added to or removed from an account, and every recovery code
 * used, with who made the change
 */
class FactorChangeAlert implements FactorChangeListenerInterface
{
    /**
     * @param AlertMailerInterface $mailer
     * @param SignInMethodPoolInterface $methods
     * @param RecoveryCodesInterface $recoveryCodes
     * @param ChangeActorNameInterface $adminName
     */
    public function __construct(
        private readonly AlertMailerInterface $mailer,
        private readonly SignInMethodPoolInterface $methods,
        private readonly RecoveryCodesInterface $recoveryCodes,
        private readonly ChangeActorNameInterface $adminName
    ) {
    }

    /**
     * @inheritDoc
     */
    public function added(FactorInterface $factor, array $details): void
    {
        $this->mailer->send(AlertKind::FactorAdded, $factor->getCustomerId(), fn (): array => [
            'method_label' => $this->methodLabel($factor),
            'factor_label' => $factor->getLabel(),
            'changed_by' => (string)__('The customer'),
            'factor_lines' => $details,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
    {
        $adminName = $this->adminName->adminUserName();
        $this->mailer->send(AlertKind::FactorRemoved, $factor->getCustomerId(), fn (): array => [
            'method_label' => $this->methodLabel($factor),
            'factor_label' => $factor->getLabel(),
            'changed_by' => (string)$this->actor($actor, $adminName),
            'factor_lines' => $details,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function recoveryCodeUsed(int $customerId): void
    {
        $this->mailer->send(AlertKind::RecoveryCodeUsed, $customerId, fn (): array => [
            'codes_left' => (string)$this->recoveryCodes->remaining($customerId),
        ]);
    }

    /**
     * Who removed a factor, in words
     *
     * @param RemovalActor $actor
     * @param string|null $adminName
     * @return Phrase
     */
    private function actor(RemovalActor $actor, ?string $adminName): Phrase
    {
        return match ($actor) {
            RemovalActor::Customer => __('The customer'),
            RemovalActor::Admin => $adminName === null ? __('A staff member') : __('Staff member %1', $adminName),
            RemovalActor::Erasure => __('A data erasure of the account'),
        };
    }

    /**
     * The name of a factor's method
     *
     * @param FactorInterface $factor
     * @return string
     */
    private function methodLabel(FactorInterface $factor): string
    {
        try {
            return $this->methods->get($factor->getMethodCode())->getLabel();
        } catch (NoSuchEntityException) {
            return $factor->getMethodCode();
        }
    }
}
