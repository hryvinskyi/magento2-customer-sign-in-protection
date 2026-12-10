<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Test\Unit\Model\Alert;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInProtection\Api\AlertKind;
use Hryvinskyi\CustomerSignInProtection\Model\Alert\AlertMailerInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Alert\ChangeActorNameInterface;
use Hryvinskyi\CustomerSignInProtection\Model\Alert\FactorChangeAlert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The alert about a removed sign-in method says who removed it: the customer, a named staff member, a staff member
 * the request cannot name, or the erasure of the account
 */
class FactorChangeAlertTest extends TestCase
{
    /**
     * @param RemovalActor $actor
     * @param string|null $adminName
     * @param string $expected
     * @return void
     */
    #[DataProvider('actors')]
    public function testARemovalSaysWhoMadeIt(RemovalActor $actor, ?string $adminName, string $expected): void
    {
        $mailer = new class implements AlertMailerInterface {
            /**
             * @var array<string, mixed>
             */
            public array $variables = [];

            /**
             * @param AlertKind $kind
             * @param int $customerId
             * @param callable(): array<string, string|array<string, string>> $variables
             * @return void
             */
            public function send(AlertKind $kind, int $customerId, callable $variables): void
            {
                $this->variables = $variables();
            }
        };
        $alert = new FactorChangeAlert(
            $mailer,
            $this->createStub(SignInMethodPoolInterface::class),
            $this->createStub(RecoveryCodesInterface::class),
            new class ($adminName) implements ChangeActorNameInterface {
                public function __construct(private readonly ?string $name)
                {
                }

                public function adminUserName(): ?string
                {
                    return $this->name;
                }
            }
        );

        $alert->removed($this->createStub(FactorInterface::class), $actor, []);

        self::assertSame($expected, $mailer->variables['changed_by'] ?? null);
    }

    /**
     * @return array<string, array{RemovalActor, string|null, string}>
     */
    public static function actors(): array
    {
        return [
            'the customer' => [RemovalActor::Customer, 'jane', 'The customer'],
            'a staff member the request names' => [RemovalActor::Admin, 'jane', 'Staff member jane'],
            'a staff member the request cannot name' => [RemovalActor::Admin, null, 'A staff member'],
            'the erasure of the account' => [RemovalActor::Erasure, 'jane', 'A data erasure of the account'],
        ];
    }
}
