<?php

namespace Kozar\MonobankInstallments\Controller\Checkout;

use Magento\Framework\App\Action\HttpPostActionInterface;

class Installments implements HttpPostActionInterface
{
    /**
     * @param \Magento\Framework\Controller\Result\JsonFactory $jsonFactory
     * @param \Kozar\MonobankInstallments\Service\InstallmentCalculator $installmentCalculator
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly \Magento\Framework\Controller\Result\JsonFactory          $jsonFactory,
        private readonly \Kozar\MonobankInstallments\Service\InstallmentCalculator $installmentCalculator,
        private readonly \Magento\Checkout\Model\Session                           $checkoutSession
    ) {
    }

    /**
     * Get installment options for current quote
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $result = $this->jsonFactory->create();

        try {
            /** @var \Magento\Quote\Model\Quote $quote */
            $quote = $this->checkoutSession->getQuote();

            if (!$quote->getId()) {
                return $result->setData([
                    'success' => false,
                    'message' => __('No active quote found')
                ]);
            }

            $installmentData = $this->installmentCalculator->calculateQuoteInstallments($quote);

            return $result->setData([
                'success' => true,
                'data' => $installmentData
            ]);

        } catch (\Exception $e) {
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
