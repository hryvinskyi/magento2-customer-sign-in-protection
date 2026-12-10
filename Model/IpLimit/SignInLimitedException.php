<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\IpLimit;

use Magento\Framework\Exception\LocalizedException;

/**
 * A sign-in refused before its password was checked: too many sign-ins from the client's network failed lately
 *
 * It is not an authentication failure: the platform's sign-in form replaces the text of one with its general answer,
 * while it shows this message as it is, so the visitor learns that the network, not the password, is the reason.
 * Every caller that refuses on any exception still refuses.
 */
class SignInLimitedException extends LocalizedException
{
}
