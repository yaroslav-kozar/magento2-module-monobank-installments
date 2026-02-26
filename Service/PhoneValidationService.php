<?php

namespace Kozar\MonobankInstallments\Service;

use Magento\Payment\Gateway\Http\ClientException;
use Magento\Payment\Gateway\Http\ConverterException;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class PhoneValidationService
{
    /**
     * @param \Kozar\MonobankInstallments\Gateway\Http\TransferFactory $transferFactory
     * @param \Kozar\MonobankInstallments\Gateway\Http\Client $httpClient
     */
    public function __construct(
        private readonly \Kozar\MonobankInstallments\Gateway\Http\TransferFactory $transferFactory,
        private readonly \Kozar\MonobankInstallments\Gateway\Http\Client          $httpClient
    ) {
    }

    /**
     * Validate phone number via Monobank API
     *
     * @param string $formattedPhone
     * @return bool
     * @throws ClientException
     * @throws ConverterException
     */
    public function validatePhone(string $formattedPhone): bool
    {
        $response = $this->httpClient->placeRequest(
            $this->transferFactory->create([
                'method' => \Laminas\Http\Request::METHOD_POST,
                'path' => Monobank::API_CLIENT_VALIDATE_PATH,
                'body' => ['phone' => $formattedPhone]
            ])
        );

        return isset($response['body']['found']) && $response['body']['found'];
    }

    /**
     * Format phone number to +380XXXXXXXXX format
     *
     * @param string $phone
     * @return string|null
     * @SuppressWarnings("php:S1142")
     */
    public function formatPhoneNumber(string $phone): ?string
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);

        if (empty($cleanPhone)) {
            return null;
        }

        if (str_starts_with($cleanPhone, '380') && strlen($cleanPhone) === 12) {
            return '+' . $cleanPhone;
        }

        if (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 10) {
            return '+38' . $cleanPhone;
        }

        if (strlen($cleanPhone) === 9) {
            return '+380' . $cleanPhone;
        }

        return null;
    }
}
