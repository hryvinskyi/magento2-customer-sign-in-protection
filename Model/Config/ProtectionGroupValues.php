<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads a setting of the group `protection` of the section `customer_sign_in`
 *
 * A number is read by the suite's one rule for number settings: a value that is not written with digits alone or is
 * below the caller's least value, a missing one included, takes the default the caller ships, so a mistyped value
 * never turns a limit off or lowers it.
 */
class ProtectionGroupValues
{
    private const PREFIX = 'customer_sign_in/protection/';

    /**
     * @param ScopeConfigInterface $config
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly SettingNumberInterface $numbers
    ) {
    }

    /**
     * Whether a setting of the group is on
     *
     * @param string $field
     * @param string $scope
     * @param int|null $scopeId
     * @return bool
     */
    public function flag(string $field, string $scope, ?int $scopeId): bool
    {
        return $this->config->isSetFlag(self::PREFIX . $field, $scope, $scopeId);
    }

    /**
     * A setting of the group as text
     *
     * @param string $field
     * @param string $scope
     * @param int|null $scopeId
     * @return string Empty when the setting holds no text
     */
    public function text(string $field, string $scope, ?int $scopeId): string
    {
        $value = $this->config->getValue(self::PREFIX . $field, $scope, $scopeId);

        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * A setting of the group as a whole number of at least `$least`
     *
     * @param string $field
     * @param string $scope
     * @param int|null $scopeId
     * @param int $least
     * @param int $default What a value that is no such number gives
     * @return int
     */
    public function wholeNumber(string $field, string $scope, ?int $scopeId, int $least, int $default): int
    {
        return $this->numbers->wholeNumber(
            $this->config->getValue(self::PREFIX . $field, $scope, $scopeId),
            $least
        ) ?? $default;
    }
}
