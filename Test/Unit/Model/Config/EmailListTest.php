<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model\Config;

use Hryvinskyi\CustomerSignInProtection\Model\Config\EmailList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A list of addresses an administrator types reads the same whatever separates the addresses, and an address typed
 * twice, in any case, is kept once as first typed
 */
class EmailListTest extends TestCase
{
    /**
     * @param string $typed
     * @param list<string> $expected
     * @return void
     */
    #[DataProvider('lists')]
    public function testReadsEveryAddressOnce(string $typed, array $expected): void
    {
        self::assertSame($expected, (new EmailList())->parse($typed));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function lists(): array
    {
        return [
            'commas, semicolons, spaces and line breaks' => [
                " it@shop.test,security@shop.test;\nsoc@shop.test  ops@shop.test ,",
                ['it@shop.test', 'security@shop.test', 'soc@shop.test', 'ops@shop.test'],
            ],
            'the same address in another case' => [
                'IT@shop.test, it@shop.test, soc@shop.test',
                ['IT@shop.test', 'soc@shop.test'],
            ],
            'nothing but separators' => [' , ; ', []],
        ];
    }
}
