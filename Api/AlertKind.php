<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Api;

/**
 * What a security alert is about
 *
 * @api
 */
enum AlertKind: string
{
    case FactorAdded = 'factor_added';
    case FactorRemoved = 'factor_removed';
    case RecoveryCodeUsed = 'recovery_code_used';
    case AccountLocked = 'account_locked';
}
