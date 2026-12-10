<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

/**
 * Outside the admin area no administrator is signed in to the request
 *
 * Reading the admin session here would open a second session in a request whose session is already open.
 */
class NoAdminName implements ChangeActorNameInterface
{
    /**
     * @inheritDoc
     */
    public function adminUserName(): ?string
    {
        return null;
    }
}
