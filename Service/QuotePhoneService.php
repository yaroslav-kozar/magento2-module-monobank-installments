<?php
namespace Kozar\MonobankInstallments\Service;

use Magento\Quote\Model\Quote;

class QuotePhoneService
{
    /**
     * @param \Magento\Quote\Api\CartRepositoryInterface $quoteRepository
     * @param PhoneValidationService $phoneValidationService
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        private readonly \Kozar\MonobankInstallments\Service\PhoneValidationService $phoneValidationService
    ) {
    }

    /**
     * Validate phone and save result to quote
     *
     * @param Quote $quote
     * @param string $phone
     * @param bool $forceValidation
     * @return array
     * @SuppressWarnings("php:S1142")
     */
    public function validateAndSavePhoneToQuote(Quote $quote, string $phone, bool $forceValidation = false): array
    {
        try {
            $formattedPhone = $this->phoneValidationService->formatPhoneNumber($phone);

            if (!$formattedPhone) {
                return [
                    'success' => false,
                    'valid' => false,
                    'message' => __('Invalid phone format')
                ];
            }

            if (!$forceValidation && $this->isPhoneValidatedForQuote($quote, $formattedPhone)) {
                return [
                    'success' => true,
                    'valid' => true,
                    'formatted_phone' => $formattedPhone,
                    'message' => __('Phone already validated'),
                    'cached' => true
                ];
            }

            $isValid = $this->phoneValidationService->validatePhone($formattedPhone);

            $quote->setData('monobank_phone_validated', $isValid ? 1 : 0);
            $quote->setData('monobank_validated_phone', $formattedPhone);
            $this->quoteRepository->save($quote);

            return [
                'success' => true,
                'valid' => $isValid,
                'formatted_phone' => $formattedPhone,
                'message' => $isValid
                    ? __('Phone validated successfully')
                    : __('Phone not found in Monobank system'),
                'cached' => false
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'valid' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Check if phone is validated for quote (БЕЗ API запитів - тільки читання з quote)
     *
     * @param Quote $quote
     * @param string|null $phoneToCheck
     * @return bool
     */
    public function isPhoneValidatedForQuote(Quote $quote, ?string $phoneToCheck = null): bool
    {
        $phoneValidated = (int)$quote->getData('monobank_phone_validated');
        $validatedPhone = $quote->getData('monobank_validated_phone');

        if (!$phoneToCheck) {
            $phoneToCheck = $quote->getShippingAddress()->getTelephone();
        }

        if (!$phoneToCheck) {
            return false;
        }

        $formattedCurrentPhone = $this->phoneValidationService->formatPhoneNumber($phoneToCheck);

        return $phoneValidated === 1 && $validatedPhone === $formattedCurrentPhone;
    }
}
