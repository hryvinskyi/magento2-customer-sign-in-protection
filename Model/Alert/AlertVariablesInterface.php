<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Magento\Framework\DataObject;

/**
 * What an alert's template is given: what every alert says about the customer, the client and the time, with what
 * one alert adds
 */
interface AlertVariablesInterface
{
    /**
     * The template variables of one alert, safe to print in its template
     *
     * A plain value is printed by the template's `{{var}}`, which escapes it; a list of lines is printed by `{{for}}`,
     * which does not, so its lines come escaped.
     *
     * @param array $variables What this alert adds; an array value is a list of label => value lines
     * @phpstan-param array<string, string|array<string, string>> $variables
     * @param int $customerId
     * @param int $storeId The store view the alert is written for, whose time zone it gives the time in
     * @return array
     * @phpstan-return array<string, string|list<DataObject>>
     */
    public function forTemplate(array $variables, int $customerId, int $storeId): array;
}
