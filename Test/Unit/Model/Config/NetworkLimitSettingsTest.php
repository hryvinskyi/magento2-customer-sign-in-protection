<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model\Config;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignInProtection\Model\Config\NetworkLimitSettings;
use Hryvinskyi\CustomerSignInProtection\Model\Config\ProtectionGroupValues;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The network limit is read by the suite's rule for number settings: 0 turns it off, and a mistyped limit gives the
 * shipped 30 failures an hour, never no limit
 */
class NetworkLimitSettingsTest extends TestCase
{
    /**
     * @param string $stored
     * @param int $limit
     * @return void
     */
    #[DataProvider('storedLimits')]
    public function testTheLimitIsZeroOrMoreAndAMistypedOneGivesTheShippedLimit(string $stored, int $limit): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);

        self::assertSame(
            $limit,
            (new NetworkLimitSettings(new ProtectionGroupValues($config, new SettingNumber())))->ipFailuresPerHour(1)
        );
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function storedLimits(): array
    {
        return [
            'zero, which turns the limit off, is taken' => ['0', 0],
            'a mistyped limit gives the shipped limit' => ['12 per hour', 30],
        ];
    }
}
