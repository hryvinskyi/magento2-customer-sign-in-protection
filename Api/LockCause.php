<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

/**
 * Which failure locked an account
 *
 * @api
 */
enum LockCause: string
{
    /**
     * A wrong password
     */
    case Password = 'password';

    /**
     * A wrong second-step code
     */
    case SecondStep = 'second_step';
}
