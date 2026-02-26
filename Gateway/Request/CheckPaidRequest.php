<?php

namespace Kozar\MonobankInstallments\Gateway\Request;

use Laminas\Http\Request;
use Magento\Payment\Gateway\Request\BuilderInterface;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class CheckPaidRequest implements BuilderInterface
{
    /**
     * Builds gateway request for checking Monobank installment order state
     *
     * @param array $buildSubject
     * @return array
     */
    public function build(array $buildSubject): array
    {
        $orderId = $buildSubject['order_id'] ?? null;

        if (!$orderId) {
            throw new \InvalidArgumentException(
                'The parameter order_id is required for order state request'
            );
        }

        return [
            'method' => Request::METHOD_POST,
            'path' => Monobank::API_ORDER_STATE_PATH,
            'body' => [
                'order_id' => $orderId
            ]
        ];
    }
}
