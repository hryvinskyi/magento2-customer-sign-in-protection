<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignInProtection\Api\ClientContextProviderInterface;
use Hryvinskyi\CustomerSignInProtection\Api\CustomerAlertDetailsInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterface;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Escaper;

/**
 * Describes the customer, the client of the current request and the time for an alert's template
 *
 * Every value is visitor input or derived from it (a user agent, a location header, a factor's name), so the lines
 * the template prints with `{{for}}` are escaped here.
 */
class AlertVariables implements AlertVariablesInterface
{
    private const TIME_FORMAT = 'Y-m-d H:i T';

    /**
     * @param CustomerAlertDetailsInterface $details
     * @param ClientContextProviderInterface $clients
     * @param StoreClocksInterface $storeClocks
     * @param UtcClockInterface $utcClock
     * @param DataObjectFactory $dataObjects
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly CustomerAlertDetailsInterface $details,
        private readonly ClientContextProviderInterface $clients,
        private readonly StoreClocksInterface $storeClocks,
        private readonly UtcClockInterface $utcClock,
        private readonly DataObjectFactory $dataObjects,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forTemplate(array $variables, int $customerId, int $storeId): array
    {
        $templateVariables = [];
        foreach ($variables as $name => $value) {
            $templateVariables[$name] = is_array($value) ? $this->lines($value) : $value;
        }
        $client = $this->clients->current();

        return $templateVariables + [
            'customer_lines' => $this->lines($this->details->detailsFor($customerId)),
            'ip_address' => $client->getIpAddress() !== '' ? $client->getIpAddress() : (string)__('Not known'),
            'location' => $this->location($client),
            'device' => $client->getDevice(),
            'user_agent' => $client->getUserAgent() !== '' ? $client->getUserAgent() : (string)__('Not sent'),
            'happened_at' => $this->storeClocks->forStore($storeId)->now()->format(self::TIME_FORMAT),
            'happened_at_utc' => $this->utcClock->now()->format(self::TIME_FORMAT),
        ];
    }

    /**
     * Label => value lines as the template's `{{for}}` reads them, escaped
     *
     * @param array $lines
     * @phpstan-param array<string, string> $lines
     * @return array
     * @phpstan-return list<DataObject>
     */
    private function lines(array $lines): array
    {
        $objects = [];
        foreach ($lines as $label => $value) {
            $objects[] = $this->dataObjects->create(['data' => [
                'label' => $this->escaper->escapeHtml($label),
                'value' => $this->escaper->escapeHtml($value),
            ]]);
        }

        return $objects;
    }

    /**
     * Where the client was, in words
     *
     * @param ClientContextInterface $client
     * @return string
     */
    private function location(ClientContextInterface $client): string
    {
        $parts = array_filter(
            [$client->getCity(), $client->getCountry()],
            static fn (?string $part): bool => $part !== null
        );

        return $parts === [] ? (string)__('Not known') : implode(', ', $parts);
    }
}
