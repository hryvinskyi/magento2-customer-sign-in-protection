<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Alert;

use Magento\Backend\Model\Auth\Session;

/**
 * The administrator signed in to the admin area
 */
class BackendAdminName implements ChangeActorNameInterface
{
    /**
     * @param Session $session
     */
    public function __construct(private readonly Session $session)
    {
    }

    /**
     * @inheritDoc
     */
    public function adminUserName(): ?string
    {
        $user = $this->session->getUser();
        $name = $user?->getUserName();

        return is_string($name) && $name !== '' ? $name : null;
    }
}
