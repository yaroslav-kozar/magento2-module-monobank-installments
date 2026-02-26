<?php

namespace Kozar\MonobankInstallments\Gateway\Http;

use Magento\Framework\Exception\LocalizedException;

class Client extends \Kozar\MonobankInstallments\Gateway\Http\AbstractClient
{
    /**
     * Process response from Monobank API
     *
     * @param \Laminas\Http\Response $response
     * @return array
     * @throws LocalizedException
     */
    protected function processResponse(\Laminas\Http\Response $response): array
    {
        $rawResponse = $response->getBody();
        $body = $this->json->unserialize($rawResponse);
        $statusCode = $response->getStatusCode();

        $traceId = $response->getHeaders()->get('Trace-Id');
        if ($traceId !== false) {
            $this->logger->notice(sprintf('Trace-Id: %s', $traceId->getFieldValue()));
        }

        match ($statusCode) {
            200, 201 => $result = [
                'status' => true,
                'body' => $body
            ],

            400 => (function () use ($body) {
                $errorMsg = $body['message'] ?? 'Bad Request';
                $this->logger->error("Bad Request (400): $errorMsg");
                throw new LocalizedException(__('Invalid request: %1', $errorMsg));
            })(),

            401, 403 => (function () use ($body) {
                $errorMsg = $body['message'] ?? 'Forbidden';
                $this->logger->error("Forbidden (403): $errorMsg");
                throw new LocalizedException(__('Forbidden: %1', $errorMsg));
            })(),

            404 => (function () use ($body) {
                $errorMsg = $body['message'] ?? 'Not Found';
                $this->logger->error("Not Found (404): $errorMsg");
                throw new LocalizedException(__('Not Found: %1', $errorMsg));
            })(),

            409 => (function () use ($body) {
                $errorMsg = $body['order_id'] ?? 'Not Found';
                $this->logger->error("Duplicate Request (409): $errorMsg");
                throw new LocalizedException(__('Duplicate request: %1', $errorMsg));
            })(),

            429 => (function () {
                $this->logger->error('Rate Limit Exceeded (429)');
                throw new LocalizedException(__('Rate limit exceeded. Please try again later.'));
            })(),

            500 => (function () use ($body) {
                $errorMsg = $body['message'] ?? 'Internal Server Error';
                $this->logger->error("Internal Error (500): $errorMsg");
                throw new LocalizedException(__('Internal Error: %1', $errorMsg));
            })(),

            default => (function () use ($rawResponse, $statusCode) {
                $this->logger->error("Unexpected response ($statusCode): $rawResponse");
                throw new LocalizedException(__('Unexpected response: %1', $rawResponse));
            })()
        };

        return $result;
    }
}
