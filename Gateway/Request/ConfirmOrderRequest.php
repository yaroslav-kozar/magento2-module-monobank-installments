<?php

namespace Kozar\MonobankInstallments\Gateway\Request;

use Laminas\Http\Request;
use Magento\Payment\Gateway\Request\BuilderInterface;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class ConfirmOrderRequest implements BuilderInterface
{
    /**
     * Builds gateway request for confirming Monobank installment order
     *
     * @param array $buildSubject
     * @return array
     */
    public function build(array $buildSubject): array
    {
        $orderId = $buildSubject['order_id'] ?? null;

        if (!$orderId) {
            throw new \InvalidArgumentException(
                'Параметр order_id є обов\'язковим для запиту підтвердження.'
            );
        }

        return [
            'method' => Request::METHOD_POST,
            'path' => Monobank::API_CONFIRM_ORDER_PATH,
            'body' => [
                'order_id' => $orderId
            ]
        ];
    }
}
