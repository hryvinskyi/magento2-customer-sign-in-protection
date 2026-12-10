<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInProtection\Test\Integration\Fixture\Container;
use Hryvinskyi\RateLimit\Model\CacheCounterStore;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The storefront's sign-in form tells a visitor whose network used up its failed sign-ins that the network is the
 * reason, in place of the form's general answer to a refused sign-in
 */
#[DbIsolation(true), AppArea('frontend')]
class SignInFormNetworkLimitTest extends AbstractController
{
    private const LIMIT = 'customer_sign_in/protection/ip_failures_per_hour';

    protected function tearDown(): void
    {
        Container::get(CacheInterface::class)->clean([CacheCounterStore::CACHE_TAG]);
        Container::get(MessageManagerInterface::class)->getMessages(true);
        parent::tearDown();
    }

    #[Config(self::LIMIT, '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheFormTellsAShutOutNetworkWhy(): void
    {
        try {
            Container::get(AccountManagementInterface::class)->authenticate('nobody@shop.test', 'guess');
        } catch (InvalidEmailOrPasswordException) {
            // The one failure the network may make this hour.
        }
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The test application has no HTTP request.');
        }
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue(['login' => [
            'username' => Container::fixtureEmail('customer'),
            'password' => 'password',
        ]]);

        $this->dispatch('customer/account/loginPost');

        $this->assertSessionMessages(
            self::equalTo(['Too many failed sign-ins came from your network. Try again later.']),
            MessageInterface::TYPE_ERROR
        );
    }
}
