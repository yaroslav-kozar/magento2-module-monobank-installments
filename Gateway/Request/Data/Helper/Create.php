<?php

namespace Kozar\MonobankInstallments\Gateway\Request\Data\Helper;

use IntlDateFormatter;
use Magento\Sales\Model\Order;

class Create
{
    /**
     * @param \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone
     * @param OrderProductsFormatter $orderProductsFormatter
     * @param \Kozar\MonobankInstallments\Model\Helper\General $generalHelper
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        private readonly OrderProductsFormatter $orderProductsFormatter,
        private readonly \Kozar\MonobankInstallments\Model\Helper\General $generalHelper
    ) {
    }

    /**
     * Build request body for Monobank create order API
     *
     * @param Order $order
     * @param \Magento\Payment\Model\InfoInterface $infoPayment
     * @return array
     */
    public function buildRequestBody(
        Order $order,
        \Magento\Payment\Model\InfoInterface $infoPayment
    ): array {
        $orderIncrementId = $this->generalHelper->getOrderIncrementId($order);
        $uniqueOrderId = $this->generateUniqueOrderId($orderIncrementId);
        $selectedInstallmentPart = $infoPayment->getAdditionalInformation('monobank_installment_parts');

        return [
            'store_order_id' => $uniqueOrderId,
            'client_phone' => $this->getCustomerPhone($order),
            'total_sum' => (float)$order->getGrandTotal(),
            'invoice' => $this->buildInvoiceData($order, $uniqueOrderId),
            'available_programs' => $this->getAvailablePrograms([$selectedInstallmentPart]),
            'products' => $this->orderProductsFormatter->format($order),
            'result_callback' => $this->generalHelper->getWebhookUrlForOrder($orderIncrementId)
        ];
    }

    /**
     * Generate unique order ID
     *
     * @param string $orderIncrementId
     * @return string
     */
    private function generateUniqueOrderId(string $orderIncrementId): string
    {
        return implode('/', [
            $orderIncrementId,
            uniqid('tmpid-')
        ]);
    }

    /**
     * Get customer phone from order
     *
     * @param Order $order
     * @return string|null
     */
    private function getCustomerPhone(Order $order): ?string
    {
        $shippingAddress = $order->getShippingAddress();
        return $shippingAddress ? $shippingAddress->getTelephone() : null;
    }

    /**
     * Build invoice data array
     *
     * @param Order $order
     * @param string $uniqueOrderId
     * @return array
     */
    private function buildInvoiceData(Order $order, string $uniqueOrderId): array
    {
        return [
            'date' => $this->formatOrderDate((string)$order->getCreatedAt()),
            'number' => $uniqueOrderId,
            'point_id' => (int)$order->getStore()->getId(),
            'source' => 'INTERNET'
        ];
    }

    /**
     * Get available installment programs
     *
     * @param array $availablePartsCount
     * @return array
     */
    private function getAvailablePrograms(array $availablePartsCount): array
    {
        return [
            [
                'available_parts_count' => $availablePartsCount,
                'type' => 'payment_installments'
            ]
        ];
    }

    /**
     * Format order creation date for API
     *
     * @param string $date
     * @return string
     */
    private function formatOrderDate(string $date): string
    {
        return $this->timezone->formatDateTime(
            $date,
            IntlDateFormatter::SHORT,
            IntlDateFormatter::NONE,
            null,
            null,
            'yyyy-MM-dd'
        );
    }
}
