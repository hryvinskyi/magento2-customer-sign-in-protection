<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeListeners;
use Hryvinskyi\CustomerSignIn\Model\RecoveryCodes;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInProtection\Model\Alert\FactorChangeAlert;
use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\Container;
use Laminas\Stdlib\ParametersInterface;
use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\SentMails;
use Magento\Backend\Model\Auth;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Bootstrap as TestBootstrap;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Request;
use PHPUnit\Framework\TestCase;

/**
 * A change to a customer's sign-in methods emails every address of the security team, when the website sends
 * alerts: the method, the customer, and the device it came from, with nothing the visitor sent rendered as markup.
 * A change a staff member makes in the admin names them. A recovery code a customer uses is mailed to the team with the
 * number of codes left. A website that sends no alerts emails no one of the team.
 */
#[DbIsolation(true), AppArea('frontend')]
class SecurityAlertMailTest extends TestCase
{
    private const ALERTS = 'customer_sign_in/protection/alerts_enabled';
    private const TEAM = 'customer_sign_in/protection/team_recipients';
    private const IT = 'it@shop.test';
    private const SOC = 'soc@shop.test';
    private const USER_AGENT = '<script>steal()</script> Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0';

    /**
     * @var SentMails
     */
    private SentMails $mails;

    protected function setUp(): void
    {
        $this->mails = SentMails::capture();
        Container::forget([FactorChangeListeners::class, FactorChangeAlert::class]);
        $this->sendUserAgent(self::USER_AGENT);
    }

    protected function tearDown(): void
    {
        $this->mails->stop();
        $this->sendUserAgent('');
        Container::forget([
            FactorChangeListeners::class,
            FactorChangeAlert::class,
            CustomerFactors::class,
            RecoveryCodes::class,
        ]);
    }

    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::IT . ', ' . self::SOC, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnAddedMethodIsMailedToEachTeamAddressWithTheDeviceItCameFrom(): void
    {
        Container::get(FactorChangeListenerInterface::class)->added(
            $this->factor(Container::fixtureId('customer')),
            ['Passkey provider' => '<b>Bitwarden</b>']
        );

        $toIt = $this->mails->bodiesTo(self::IT);
        self::assertCount(1, $toIt);
        self::assertCount(1, $this->mails->bodiesTo(self::SOC));
        self::assertStringContainsString('Work laptop', $toIt[0]);
        self::assertStringContainsString(Container::fixtureEmail('customer'), $toIt[0]);
        self::assertStringContainsString('Chrome on Windows', $toIt[0]);
        self::assertStringContainsString('&lt;script&gt;steal()', $toIt[0]);
        self::assertStringContainsString('&lt;b&gt;Bitwarden', $toIt[0]);
        self::assertStringNotContainsString('<script>steal()', $toIt[0]);
        self::assertStringNotContainsString('<b>Bitwarden', $toIt[0]);
    }

    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::IT . ', ' . self::SOC, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAUsedRecoveryCodeIsMailedToEachTeamAddressWithTheCodesLeft(): void
    {
        $customerId = Container::fixtureId('customer');
        Container::objects()->addSharedInstance($this->secondStepDue(), CustomerFactors::class);
        Container::forget([RecoveryCodes::class]);
        $recovery = Container::get(RecoveryCodesInterface::class);
        $codes = $recovery->regenerate($customerId);
        $this->mails->messages = [];

        $used = $recovery->consume($customerId, $codes[0]);

        self::assertTrue($used);
        $toIt = $this->mails->bodiesTo(self::IT);
        self::assertCount(1, $toIt);
        self::assertCount(1, $this->mails->bodiesTo(self::SOC));
        self::assertMatchesRegularExpression(
            sprintf('#Recovery codes left</th><td[^>]*>%d</td>#', count($codes) - 1),
            $toIt[0]
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    #[Config(self::TEAM, self::IT, ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testAWebsiteThatSendsNoAlertsMailsNoOneOfTheTeam(): void
    {
        Container::get(FactorChangeListenerInterface::class)->added(
            $this->factor(Container::fixtureId('customer')),
            []
        );

        self::assertSame([], $this->mails->bodiesTo(self::IT));
        self::assertCount(1, $this->mails->bodiesTo(Container::fixtureEmail('customer')), 'The customer still hears.');
    }

    #[AppArea('adminhtml')]
    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::IT, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARemovalInTheAdminNamesTheStaffMember(): void
    {
        $auth = Container::get(Auth::class);
        $auth->login(TestBootstrap::ADMIN_NAME, TestBootstrap::ADMIN_PASSWORD);

        try {
            Container::get(FactorChangeListenerInterface::class)->removed(
                $this->factor(Container::fixtureId('customer')),
                RemovalActor::Admin,
                []
            );
        } finally {
            $auth->logout();
        }

        $toIt = $this->mails->bodiesTo(self::IT);
        self::assertCount(1, $toIt);
        self::assertStringContainsString('Staff member ' . TestBootstrap::ADMIN_NAME, $toIt[0]);
    }

    /**
     * Make the requests that follow send a user agent
     *
     * @param string $userAgent
     * @return void
     */
    private function sendUserAgent(string $userAgent): void
    {
        $request = Container::get(RequestInterface::class);
        if (!$request instanceof Request) {
            throw new \LogicException('The test application has no test request.');
        }
        $server = $request->getServer();
        if (!$server instanceof ParametersInterface) {
            throw new \LogicException('The test request has no server parameters.');
        }
        $server->set('HTTP_USER_AGENT', $userAgent);
    }

    /**
     * Factors that make a second step due for every customer, so recovery codes may be issued
     *
     * @return CustomerFactorsInterface
     */
    private function secondStepDue(): CustomerFactorsInterface
    {
        return new class implements CustomerFactorsInterface {
            public function listFor(int $customerId): array
            {
                return [];
            }

            public function get(int $customerId, int $factorId): FactorInterface
            {
                throw new \LogicException('No factor is read here.');
            }

            public function requiresVerification(int $customerId): bool
            {
                return true;
            }
        };
    }

    /**
     * A sign-in method of the customer
     *
     * @param int $customerId
     * @return FactorInterface
     */
    private function factor(int $customerId): FactorInterface
    {
        return new class ($customerId) implements FactorInterface {
            public function __construct(private readonly int $customerId)
            {
            }

            public function getFactorId(): int
            {
                return 41;
            }

            public function getCustomerId(): int
            {
                return $this->customerId;
            }

            public function getMethodCode(): string
            {
                return 'passkey';
            }

            public function getLabel(): string
            {
                return 'Work laptop';
            }

            public function getCreatedAt(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-12-10 09:00:00');
            }

            public function getLastUsedAt(): ?\DateTimeImmutable
            {
                return null;
            }
        };
    }
}
