<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the alert settings of the group **Protection and Alerts**
 */
class AlertSettings implements AlertSettingsInterface
{
    private const DEFAULT_SENDER = 'general';

    /**
     * @param ProtectionGroupValues $values
     * @param EmailList $emailList
     */
    public function __construct(
        private readonly ProtectionGroupValues $values,
        private readonly EmailList $emailList
    ) {
    }

    /**
     * @inheritDoc
     */
    public function alertsEnabled(int $websiteId): bool
    {
        return $this->values->flag('alerts_enabled', ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function teamRecipients(int $websiteId): array
    {
        return $this->emailList->parse(
            $this->values->text('team_recipients', ScopeInterface::SCOPE_WEBSITE, $websiteId)
        );
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        $identity = $this->values->text('alert_sender_identity', ScopeInterface::SCOPE_STORE, $storeId);

        return $identity === '' ? self::DEFAULT_SENDER : $identity;
    }

    /**
     * @inheritDoc
     */
    public function template(AlertKind $kind, int $storeId): string
    {
        return $this->values->text('template_' . $kind->value, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
