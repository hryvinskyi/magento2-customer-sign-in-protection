<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model;

use Hryvinskyi\CustomerSignInProtection\Model\UserAgentSummary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A user agent is summarised by the first browser rule and the first platform rule it matches, in the order the
 * store lists them; a part that matches no rule is left out, and with neither the device is unknown
 */
class UserAgentSummaryTest extends TestCase
{
    /**
     * @param string $userAgent
     * @param string $expected
     * @return void
     */
    #[DataProvider('userAgents')]
    public function testSummarisesByTheFirstRuleThatMatches(string $userAgent, string $expected): void
    {
        $summary = new UserAgentSummary(
            [
                'edge' => ['pattern' => '#\bEdg/#', 'label' => 'Edge'],
                'chrome' => ['pattern' => '#\bChrome/#', 'label' => 'Chrome'],
            ],
            [
                'android' => ['pattern' => '#\bAndroid\b#', 'label' => 'Android'],
                'linux' => ['pattern' => '#\bLinux\b#', 'label' => 'Linux'],
            ]
        );

        self::assertSame($expected, $summary->summarise($userAgent));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function userAgents(): array
    {
        return [
            'both parts, each by its first rule' => ['Linux; Android 14 Chrome/120 Edg/120', 'Edge on Android'],
            'a browser alone' => ['Chrome/120', 'Chrome'],
            'a platform alone' => ['curl on Linux', 'Linux'],
            'neither' => ['', 'Unknown device'],
        ];
    }
}
