<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Integration\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;
use Hryvinskyi\CustomerSignInProtection\Model\IpLimit\SignInLimitedException;
use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\Container;
use Laminas\Stdlib\ParametersInterface;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Request;
use PHPUnit\Framework\TestCase;

/**
 * Failed sign-ins from one network, on any account, count towards one hourly limit of the website: wrong passwords,
 * unknown email addresses and wrong second-step codes alike. A network that reached it signs in to no account, not
 * even with a right password, and checks no second-step code, which it is told is refused for its network; another
 * network is not held back.
 */
#[DbIsolation(true), AppArea('frontend')]
class NetworkLimitTest extends TestCase
{
    private const LIMIT = 'customer_sign_in/protection/ip_failures_per_hour';
    private const GUESSING = '198.51.100.7';
    private const ELSEWHERE = '203.0.113.9';

    protected function tearDown(): void
    {
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
        $this->comeFrom('');
    }

    #[Config(self::LIMIT, '2', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'guessed')]
    #[DataFixture(CustomerFixture::class, as: 'other')]
    public function testWrongPasswordsAndUnknownAddressesShutTheNetworkOutOfEveryAccount(): void
    {
        $accounts = Container::get(AccountManagementInterface::class);
        $this->comeFrom(self::GUESSING);

        $failures = [
            $this->failure(static fn () => $accounts->authenticate(Container::fixtureEmail('guessed'), 'guess')),
            $this->failure(static fn () => $accounts->authenticate('nobody@shop.test', 'guess')),
            $this->failure(static fn () => $accounts->authenticate(Container::fixtureEmail('other'), 'password')),
        ];
        $this->comeFrom(self::ELSEWHERE);
        $elsewhere = $accounts->authenticate(Container::fixtureEmail('other'), 'password');

        self::assertSame(
            [
                InvalidEmailOrPasswordException::class,
                InvalidEmailOrPasswordException::class,
                SignInLimitedException::class,
            ],
            array_map(static fn (?\Throwable $failure): ?string => $failure ? $failure::class : null, $failures)
        );
        self::assertSame((string)Container::fixtureId('other'), (string)$elsewhere->getId());
    }

    #[Config(self::LIMIT, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAWrongCodeCountsAndANetworkAtItsLimitChecksNoCode(): void
    {
        $customerId = Container::fixtureId('customer');
        $websiteId = (int)Container::get(StoreManagerInterface::class)->getWebsite('base')->getId();
        $admissions = Container::get(VerificationAdmissionInterface::class);
        $this->comeFrom(self::GUESSING);

        Container::get(SecondStepFailedListenerInterface::class)->failed($customerId, $websiteId);
        $guessing = $admissions->refusal($customerId, $websiteId);
        $this->comeFrom(self::ELSEWHERE);

        self::assertSame(
            [RefusalReason::NetworkLimited, null],
            [$guessing, $admissions->refusal($customerId, $websiteId)]
        );
    }

    /**
     * Make the requests that follow come from an address
     *
     * @param string $address
     * @return void
     */
    private function comeFrom(string $address): void
    {
        $request = Container::get(RequestInterface::class);
        if (!$request instanceof Request) {
            throw new \LogicException('The test application has no test request.');
        }
        $server = $request->getServer();
        if (!$server instanceof ParametersInterface) {
            throw new \LogicException('The test request has no server parameters.');
        }
        $server->set('REMOTE_ADDR', $address);
        Container::get(RemoteAddress::class)->_resetState();
    }

    /**
     * What a sign-in threw
     *
     * @param callable $signIn
     * @return \Throwable|null
     */
    private function failure(callable $signIn): ?\Throwable
    {
        try {
            $signIn();
        } catch (\Throwable $failure) {
            return $failure;
        }

        return null;
    }
}
