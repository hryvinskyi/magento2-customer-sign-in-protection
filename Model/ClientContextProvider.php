<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInProtection\Model;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\CustomerSignInProtection\Api\ClientContextProviderInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterface;
use Hryvinskyi\CustomerSignInProtection\Api\Data\ClientContextInterfaceFactory;
use Hryvinskyi\CustomerSignInProtection\Model\Config\ClientHeadersInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\HTTP\Header;

/**
 * Describes the client of the current request from its network address, its user agent and the location headers the
 * store is set to read
 *
 * The network address is the visitor's address as the store resolves it: from the one proxy header the store trusts
 * when it names one, otherwise the address the request came from. The location comes from headers whatever runs in
 * front of the store adds; a request that reaches the store another way can forge them, so they are read only when
 * the store names them.
 */
class ClientContextProvider implements ClientContextProviderInterface
{
    /**
     * @param ClientAddressInterface $clientAddress
     * @param Header $headers
     * @param HttpRequest $request
     * @param UserAgentSummaryInterface $summary
     * @param ClientHeadersInterface $clientHeaders
     * @param ClientContextInterfaceFactory $contexts
     */
    public function __construct(
        private readonly ClientAddressInterface $clientAddress,
        private readonly Header $headers,
        private readonly HttpRequest $request,
        private readonly UserAgentSummaryInterface $summary,
        private readonly ClientHeadersInterface $clientHeaders,
        private readonly ClientContextInterfaceFactory $contexts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): ClientContextInterface
    {
        $address = $this->clientAddress->current();
        $userAgent = (string)$this->headers->getHttpUserAgent();

        return $this->contexts->create([
            'ipAddress' => $address,
            'userAgent' => $userAgent,
            'device' => $this->summary->summarise($userAgent),
            'country' => $this->header($this->clientHeaders->countryHeader()),
            'city' => $this->header($this->clientHeaders->cityHeader()),
        ]);
    }

    /**
     * A request header the store is set to read
     *
     * @param string $name Empty when the store reads none
     * @return string|null
     */
    private function header(string $name): ?string
    {
        if ($name === '') {
            return null;
        }
        $value = $this->request->getHeader($name);

        return is_string($value) ? $value : null;
    }
}
