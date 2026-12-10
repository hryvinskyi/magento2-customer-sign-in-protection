<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

/**
 * Names the staff member who made the change an alert reports
 *
 * Only the admin area knows one: the global preference answers null, the admin area's reads its session.
 */
interface ChangeActorNameInterface
{
    /**
     * The user name of the administrator signed in to this request
     *
     * @return string|null Null outside the admin area, or when nobody is signed in to it
     */
    public function adminUserName(): ?string;
}
