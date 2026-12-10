<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model;

/**
 * Names the browser and the platform from two ordered rule tables, the first matching rule of each winning
 *
 * The tables are data, in the global `etc/di.xml`: each rule is a `pattern` (a regular expression tried against the
 * user agent) and a `label`. A browser whose user agent also carries another browser's token (Edge and Opera carry
 * Chrome's, Chrome carries Safari's) comes before that browser.
 */
class UserAgentSummary implements UserAgentSummaryInterface
{
    /**
     * @param array $browsers
     * @param array $platforms
     * @phpstan-param array<string, array{pattern: string, label: string}> $browsers
     * @phpstan-param array<string, array{pattern: string, label: string}> $platforms
     */
    public function __construct(
        private readonly array $browsers = [],
        private readonly array $platforms = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function summarise(string $userAgent): string
    {
        $browser = $this->firstMatch($this->browsers, $userAgent);
        $platform = $this->firstMatch($this->platforms, $userAgent);
        if ($browser !== null && $platform !== null) {
            return (string)__('%1 on %2', $browser, $platform);
        }

        return $browser ?? $platform ?? (string)__('Unknown device');
    }

    /**
     * The label of the first rule whose pattern matches
     *
     * @param array $rules
     * @phpstan-param array<string, array{pattern: string, label: string}> $rules
     * @param string $userAgent
     * @return string|null
     */
    private function firstMatch(array $rules, string $userAgent): ?string
    {
        foreach ($rules as $rule) {
            if (preg_match($rule['pattern'], $userAgent) === 1) {
                return $rule['label'];
            }
        }

        return null;
    }
}
