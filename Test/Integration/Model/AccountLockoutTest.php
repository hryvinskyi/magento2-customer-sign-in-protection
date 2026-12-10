<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationClaimInterface;
use Hryvinskyi\CustomerSignInProtection\Observer\DeferredUnlock;
use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\SentMails;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Config\ScopeInterface as ConfigScope;
use Magento\Framework\Event\Config as EventConfig;
use Magento\Framework\Event\Config\Data as EventConfigData;
use Magento\Framework\Event\Manager as EventManager;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Magento\Framework\Exception\State\UserLockedException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One count of failed sign-ins per account, as the store's lockout settings set it:
 * - every second-step code entered counts before it is checked, and the entry that reaches the limit locks the
 *   account; a locked account checks no code, and the staff hear of the lock once, when the code is found wrong;
 * - a right code at the limit opens the account again and tells the staff nothing;
 * - the wrong password that locks the account tells the staff in the same request, after the sign-in loaded the
 *   customer, and a later attempt on the locked account tells them nothing more;
 * - an entry and a wrong password each count on top of the failures other requests wrote since this one loaded the
 *   customer;
 * - a sign-in that passes ends the count and the lock;
 * - a right password ends the count only for a customer with no second step, in every area that signs in with one.
 */
#[DbIsolation(true), AppArea('frontend')]
class AccountLockoutTest extends TestCase
{
    private const FAILURES = 'customer/password/lockout_failures';
    private const ALERTS = 'customer_sign_in/protection/alerts_enabled';
    private const TEAM = 'customer_sign_in/protection/team_recipients';
    private const TEAM_ADDRESS = 'security@shop.test';

    /**
     * @var SentMails
     */
    private SentMails $mails;

    protected function setUp(): void
    {
        $this->mails = SentMails::capture();
        Container::forget([DeferredUnlock::class, CustomerFactors::class]);
    }

    protected function tearDown(): void
    {
        $this->mails->stop();
        Container::forget([DeferredUnlock::class, CustomerFactors::class]);
        Container::get(CustomerRegistry::class)->_resetState();
        // Wrong codes also count against the network; its counters outlive the database transaction.
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
    }

    #[Config(self::FAILURES, '3')]
    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::TEAM_ADDRESS, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testWrongCodesLockTheAccountWhichThenChecksNoCodeAndTheStaffHearOnce(): void
    {
        $customerId = Container::fixtureId('customer');
        $claims = Container::get(VerificationClaimInterface::class);

        $failed = Container::get(SecondStepFailedListenerInterface::class);

        $answers = [];
        for ($entry = 1; $entry <= 4; $entry++) {
            $answer = $claims->claim($customerId, $this->websiteId());
            if ($answer === null) {
                $failed->failed($customerId, $this->websiteId());
            }
            $answers[] = $answer;
        }

        self::assertSame([null, null, null, RefusalReason::TooManyFailures], $answers);
        self::assertSame(
            RefusalReason::TooManyFailures,
            Container::get(VerificationAdmissionInterface::class)->refusal($customerId, $this->websiteId())
        );
        $alerts = $this->mails->bodiesTo(self::TEAM_ADDRESS);
        self::assertCount(1, $alerts);
        self::assertStringContainsString('Wrong second-step codes', $alerts[0]);
        self::assertStringContainsString(Container::fixtureEmail('customer'), $alerts[0]);
    }

    #[Config(self::FAILURES, '3')]
    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::TEAM_ADDRESS, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARightCodeThatReachesTheLimitOpensTheAccountAndTellsTheStaffNothing(): void
    {
        $customerId = Container::fixtureId('customer');
        $claims = Container::get(VerificationClaimInterface::class);
        $failed = Container::get(SecondStepFailedListenerInterface::class);
        for ($entry = 1; $entry <= 2; $entry++) {
            $claims->claim($customerId, $this->websiteId());
            $failed->failed($customerId, $this->websiteId());
        }

        $answer = $claims->claim($customerId, $this->websiteId());
        Container::get(SignInPassedListenerInterface::class)->passed($customerId, $this->websiteId());

        self::assertNull($answer, 'The entry that reaches the limit is still checked.');
        self::assertSame([], $this->mails->bodiesTo(self::TEAM_ADDRESS));
        self::assertSame(['failures_num' => '0', 'lock_expires' => null], $this->auth($customerId));
    }

    #[Config(self::FAILURES, '2')]
    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::TEAM_ADDRESS, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePasswordThatLocksTheAccountTellsTheStaffInThatRequest(): void
    {
        $accounts = Container::get(AccountManagementInterface::class);
        $email = Container::fixtureEmail('customer');

        $alertsAfter = [];
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $accounts->authenticate($email, 'guess');
            } catch (InvalidEmailOrPasswordException | UserLockedException) {
                $alertsAfter[] = count($this->mails->bodiesTo(self::TEAM_ADDRESS));
            }
        }

        self::assertSame([0, 1, 1], $alertsAfter);
        self::assertStringContainsString('Wrong passwords', $this->mails->bodiesTo(self::TEAM_ADDRESS)[0]);
    }

    #[Config(self::FAILURES, '3')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnEntryCountsOnTopOfFailuresWrittenSinceTheCustomerWasLoaded(): void
    {
        $customerId = Container::fixtureId('customer');
        Container::get(CustomerRegistry::class)->retrieveSecureData($customerId);
        $this->writeAuth($customerId, ['failures_num' => 2, 'first_failure' => gmdate('Y-m-d H:i:s')]);

        Container::get(VerificationClaimInterface::class)->claim($customerId, $this->websiteId());

        self::assertNotNull($this->auth($customerId)['lock_expires'], 'The third failure locks the account.');
    }

    #[Config(self::FAILURES, '3')]
    #[Config(self::ALERTS, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[Config(self::TEAM, self::TEAM_ADDRESS, ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAWrongPasswordCountsOnTopOfFailuresWrittenSinceTheCustomerWasLoaded(): void
    {
        $customerId = Container::fixtureId('customer');
        Container::get(CustomerRegistry::class)->retrieveSecureData($customerId);
        $this->writeAuth($customerId, ['failures_num' => 2, 'first_failure' => gmdate('Y-m-d H:i:s')]);

        try {
            Container::get(AccountManagementInterface::class)->authenticate(
                Container::fixtureEmail('customer'),
                'guess'
            );
        } catch (InvalidEmailOrPasswordException | UserLockedException) {
            // The wrong password is refused; what it counted is read below.
        }

        self::assertNotNull($this->auth($customerId)['lock_expires'], 'The third failure locks the account.');
        self::assertCount(1, $this->mails->bodiesTo(self::TEAM_ADDRESS));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASignInThatPassesEndsTheCountAndTheLock(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->writeAuth($customerId, [
            'failures_num' => 10,
            'first_failure' => gmdate('Y-m-d H:i:s'),
            'lock_expires' => gmdate('Y-m-d H:i:s', time() + 3600),
        ]);

        Container::get(SignInPassedListenerInterface::class)->passed($customerId, $this->websiteId());

        self::assertSame(['failures_num' => '0', 'lock_expires' => null], $this->auth($customerId));
    }

    /**
     * @param string $area
     * @param bool $hasSecondStep
     * @param string $failuresLeft
     * @return void
     */
    #[DataProvider('rightPasswords')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARightPasswordEndsTheCountOnlyWithoutASecondStep(
        string $area,
        bool $hasSecondStep,
        string $failuresLeft
    ): void {
        $customerId = Container::fixtureId('customer');
        $this->writeAuth($customerId, ['failures_num' => 2, 'first_failure' => gmdate('Y-m-d H:i:s')]);
        Container::objects()->addSharedInstance($this->factors($hasSecondStep), CustomerFactors::class);
        $customer = Container::get(CustomerRegistry::class)->retrieve((string)$customerId);
        $scope = Container::get(ConfigScope::class);
        $storefront = $scope->getCurrentScope();
        $scope->setCurrentScope($area);

        try {
            $this->areaEvents()->dispatch('customer_customer_authenticated', [
                'model' => $customer,
                'password' => 'password',
            ]);
        } finally {
            $scope->setCurrentScope($storefront);
        }

        self::assertSame($failuresLeft, $this->auth($customerId)['failures_num']);
    }

    /**
     * @return array<string, array{string, bool, string}>
     */
    public static function rightPasswords(): array
    {
        return [
            'storefront, second step' => ['frontend', true, '2'],
            'REST token, second step' => ['webapi_rest', true, '2'],
            'SOAP token, second step' => ['webapi_soap', true, '2'],
            'GraphQL token, second step' => ['graphql', true, '2'],
            'storefront, no second step' => ['frontend', false, '0'],
        ];
    }

    /**
     * An event manager that reads the observers of the current area alone, as a request of that area does
     *
     * The application's shared event configuration keeps the observers of every area it loaded before, and the
     * storefront this test starts in disables the platform's unlock already.
     *
     * @return ManagerInterface
     */
    private function areaEvents(): ManagerInterface
    {
        $objects = Container::objects();
        $manager = $objects->create(EventManager::class, [
            'eventConfig' => $objects->create(EventConfig::class, [
                'dataContainer' => $objects->create(EventConfigData::class),
            ]),
        ]);
        if (!$manager instanceof ManagerInterface) {
            throw new \LogicException('The test application made no event manager.');
        }

        return $manager;
    }

    /**
     * Factors that make every customer need a second step, or none
     *
     * @param bool $required
     * @return CustomerFactorsInterface
     */
    private function factors(bool $required): CustomerFactorsInterface
    {
        return new class ($required) implements CustomerFactorsInterface {
            public function __construct(private readonly bool $required)
            {
            }

            public function listFor(int $customerId): array
            {
                return [];
            }

            public function get(int $customerId, int $factorId): \Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface
            {
                throw new \LogicException('No factor is read here.');
            }

            public function requiresVerification(int $customerId): bool
            {
                return $this->required;
            }
        };
    }

    /**
     * The website the customer fixture signs up on
     *
     * @return int
     */
    private function websiteId(): int
    {
        return (int)Container::get(StoreManagerInterface::class)->getWebsite('base')->getId();
    }

    /**
     * Write the customer's failure count as another request would
     *
     * @param int $customerId
     * @param array<string, int|string> $values
     * @return void
     */
    private function writeAuth(int $customerId, array $values): void
    {
        $resources = Container::get(ResourceConnection::class);
        $resources->getConnection()->update(
            $resources->getTableName('customer_entity'),
            $values,
            ['entity_id = ?' => $customerId]
        );
    }

    /**
     * The customer's failure count and lock as stored
     *
     * @param int $customerId
     * @return array{failures_num: string|null, lock_expires: string|null}
     */
    private function auth(int $customerId): array
    {
        $resources = Container::get(ResourceConnection::class);
        $connection = $resources->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($resources->getTableName('customer_entity'), ['failures_num', 'lock_expires'])
                ->where('entity_id = ?', $customerId)
        );
        if (!is_array($row)) {
            throw new \LogicException('The customer is gone.');
        }

        return [
            'failures_num' => is_scalar($row['failures_num']) ? (string)$row['failures_num'] : null,
            'lock_expires' => is_scalar($row['lock_expires']) ? (string)$row['lock_expires'] : null,
        ];
    }
}
