<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Integration\Model\Config;

use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\Container;
use Magento\Config\Console\Command\ConfigSetCommand;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Console\Cli;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `bin/magento config:set` saves a platform lockout setting of 0, which turns account locking off, and refuses one
 * that is not written with digits alone, saying what 0 does; the setting keeps the value it had
 */
#[DbIsolation(true)]
class PlatformLockoutSettingTest extends TestCase
{
    private const FAILURES = 'customer/password/lockout_failures';

    protected function tearDown(): void
    {
        // The command cleans the configuration cache, which outlives the database transaction.
        Container::get(ReinitableConfigInterface::class)->reinit();
    }

    public function testConfigSetRefusesALockoutLimitNotWrittenWithDigitsAlone(): void
    {
        $command = new CommandTester(Container::get(ConfigSetCommand::class));
        $command->execute(['path' => self::FAILURES, 'value' => '0']);

        $status = $command->execute(['path' => self::FAILURES, 'value' => '7x']);

        self::assertSame(Cli::RETURN_FAILURE, $status);
        self::assertStringContainsString('"7x"', $command->getDisplay());
        self::assertStringContainsString('0 turns account locking off.', $command->getDisplay());
        self::assertSame('0', Container::get(ScopeConfigInterface::class)->getValue(self::FAILURES));
    }
}
