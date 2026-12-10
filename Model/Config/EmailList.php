<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model\Config;

/**
 * Reads a list of e-mail addresses an administrator typed: separated by commas, semicolons, spaces or new lines,
 * each address once whatever its letter case
 */
class EmailList
{
    /**
     * The addresses in the order they were typed
     *
     * @param string $list
     * @return array
     * @phpstan-return list<string>
     */
    public function parse(string $list): array
    {
        $addresses = [];
        foreach (preg_split('/[\s,;]+/', $list, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $address) {
            $addresses[mb_strtolower($address)] ??= $address;
        }

        return array_values($addresses);
    }
}
