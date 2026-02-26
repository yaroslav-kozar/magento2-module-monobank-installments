<?php

namespace Kozar\MonobankInstallments\Gateway\Http;

use Magento\Payment\Gateway\Http\ClientInterface;
use Laminas\Http\ClientFactory;
use Kozar\MonobankInstallments\Logger\Logger;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Payment\Gateway\Http\TransferInterface;
use Laminas\Http\Client as LaminasClient;
use Laminas\Http\Request;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Gateway\Http\ClientException;
use InvalidArgumentException;

abstract class AbstractClient implements ClientInterface
{
    /**
     * @param Logger $logger
     * @param ClientFactory $httpClientFactory
     * @param Json $json
     */
    public function __construct(
        protected readonly ClientFactory $httpClientFactory,
        protected readonly Logger $logger,
        protected readonly Json $json
    ) {
    }

    /**
     * @inheritDoc
     */
    public function placeRequest(TransferInterface $transferObject)
    {
        try {
            /** @var LaminasClient $client */
            $client = $this->httpClientFactory->create();
            $client->setUri($transferObject->getUri());
            $client->setHeaders($transferObject->getHeaders());
            $client->setOptions([
                'timeout' => 5,
                'sslverifypeer' => true,
                'sslverifyhost' => 2,
            ]);

            switch ($transferObject->getMethod()) {
                case Request::METHOD_POST:
                    $client->setMethod($transferObject->getMethod());
                    if (!empty($transferObject->getBody())) {
                        $client->setRawBody($this->json->serialize($transferObject->getBody()));
                    }
                    break;
                case Request::METHOD_GET:
                    $client->setMethod($transferObject->getMethod());
                    if (!empty($transferObject->getBody())) {
                        $client->setParameterGet($transferObject->getBody());
                    }
                    break;
                default:
                    throw new InvalidArgumentException("Unsupported HTTP method: %1", $transferObject->getMethod());
            }

            $this->logger->notice(sprintf(
                '[Monobank API] %s %s',
                $transferObject->getMethod(),
                $transferObject->getUri()
            ));

            $response = $this->processResponse($client->send());
        } catch (\Exception $e) {
            throw new ClientException(__($e->getMessage()));
        }

        return $response;
    }

    /**
     * Process response from API
     *
     * @param \Laminas\Http\Response $response
     * @return array
     * @throws LocalizedException
     */
    abstract protected function processResponse(\Laminas\Http\Response $response): array;
}
