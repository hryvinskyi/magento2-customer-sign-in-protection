<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Api\AlertRecipientSourceInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Config\AlertSettingsInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends an alert, one message per reader, as the default store view of the customer's website
 *
 * The readers are a store's staff, who read every alert of a website, while a customer's own store view may be any
 * of its languages: the default store view gives one language, one template and one time zone per website. An alert
 * that cannot be sent is logged; a failure never reaches the sign-in that caused the alert.
 */
class TransportAlertMailer implements AlertMailerInterface
{
    /**
     * @param CustomerRepositoryInterface $customers
     * @param AlertSettingsInterface $settings
     * @param AlertRecipientSourceInterface $recipients
     * @param AlertVariablesInterface $templateVariables
     * @param StoreManagerInterface $stores
     * @param Emulation $emulation
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly AlertSettingsInterface $settings,
        private readonly AlertRecipientSourceInterface $recipients,
        private readonly AlertVariablesInterface $templateVariables,
        private readonly StoreManagerInterface $stores,
        private readonly Emulation $emulation,
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function send(AlertKind $kind, int $customerId, callable $variables): void
    {
        try {
            $websiteId = (int)$this->customers->getById($customerId)->getWebsiteId();
            if (!$this->settings->alertsEnabled($websiteId)) {
                return;
            }
            $recipients = $this->recipients->recipientsFor($kind, $customerId);
            if ($recipients === []) {
                return;
            }
            $storeId = $this->defaultStoreOf($websiteId);
        } catch (\Throwable $failure) {
            $this->logger->error('A security alert was not sent.', ['alert' => $kind->value, 'exception' => $failure]);

            return;
        }

        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        $this->inlineTranslation->suspend();
        try {
            $templateVariables = $this->templateVariables->forTemplate($variables(), $customerId, $storeId);
            foreach ($recipients as $recipient) {
                $this->sendTo($recipient, $kind, $storeId, $templateVariables);
            }
        } catch (\Throwable $failure) {
            $this->logger->error('A security alert was not sent.', ['alert' => $kind->value, 'exception' => $failure]);
        } finally {
            $this->inlineTranslation->resume();
            $this->emulation->stopEnvironmentEmulation();
        }
    }

    /**
     * Send one message
     *
     * @param string $recipient
     * @param AlertKind $kind
     * @param int $storeId
     * @param array $templateVariables
     * @phpstan-param array<string, mixed> $templateVariables
     * @return void
     */
    private function sendTo(string $recipient, AlertKind $kind, int $storeId, array $templateVariables): void
    {
        try {
            // The recipient is added last, right before the builder resets itself, so a message that fails while
            // it is built leaves no recipient behind for the next one.
            $this->transportBuilder
                ->setTemplateIdentifier($this->settings->template($kind, $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($templateVariables)
                ->setFromByScope($this->settings->senderIdentity($storeId), $storeId)
                ->addTo($recipient)
                ->getTransport()
                ->sendMessage();
        } catch (\Throwable $failure) {
            $this->logger->error('A security alert could not be sent to one of its readers.', [
                'alert' => $kind->value,
                'exception' => $failure,
            ]);
        }
    }

    /**
     * The default store view of a website
     *
     * @param int $websiteId
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function defaultStoreOf(int $websiteId): int
    {
        $groupId = (int)$this->stores->getWebsite($websiteId)->getDefaultGroupId();

        return (int)$this->stores->getGroup((string)$groupId)->getDefaultStoreId();
    }
}
