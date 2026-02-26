<?php

namespace Kozar\MonobankInstallments\Gateway\Http;


class TransferFactory implements \Magento\Payment\Gateway\Http\TransferFactoryInterface
{
    /**
     * @param \Magento\Payment\Gateway\Http\TransferBuilder $transferBuilder
     * @param \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
     */
    public function __construct(
        private readonly \Magento\Payment\Gateway\Http\TransferBuilder $transferBuilder,
        private readonly \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
    ) {
    }

    /**
     * Builds gateway transfer object
     *
     * @param array $request
     * @return \Magento\Payment\Gateway\Http\TransferInterface
     */
    public function create(array $request): \Magento\Payment\Gateway\Http\TransferInterface
    {
        $this->transferBuilder
            ->setMethod($request['method'])
            ->setHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'signature' => $this->getSignature($request['body']),
                'store-id' => $this->configHelper->getStoreId(),

            ])
            ->setBody($request['body'] ?? [])
            ->setUri($this->getEndpointUrl($request['path']));
        return $this->transferBuilder->build();
    }

    /**
     * Get Endpoint URL
     *
     * @param string $path
     * @return string
     */
    private function getEndpointUrl(string $path): string
    {
        $endpointBaseUrl = $this->configHelper->getApiUrl();

        return rtrim($endpointBaseUrl, '/') . '/' . trim($path, '/');
    }

    /**
     * Authorize request/response with signing
     *
     * @param array $body
     * @return string
     */
    private function getSignature(array $body): string
    {
        $jsonString = json_encode($body);

        return base64_encode(hash_hmac(
            "sha256",
            $jsonString,
            $this->configHelper->getSecretKey(),
            true
        ));
    }
}
