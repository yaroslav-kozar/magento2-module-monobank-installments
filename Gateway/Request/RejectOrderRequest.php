<?php

namespace Kozar\MonobankInstallments\Gateway\Request;

use Laminas\Http\Request;
use Magento\Payment\Gateway\Request\BuilderInterface;
use Kozar\MonobankInstallments\Exception\RejectBuildException;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class RejectOrderRequest implements BuilderInterface
{
    /**
     * Builds gateway request for rejecting Monobank installment order
     *
     * @param array $buildSubject
     * @return array
     */
    public function build(array $buildSubject): array
    {
        $orderId = $buildSubject['order_id'] ?? null;

        if (!$orderId) {
            throw new RejectBuildException('The parameter order_id is required for reject request');
        }

        return [
            'method' => Request::METHOD_POST,
            'path' => Monobank::API_REJECT_ORDER_PATH,
            'body' => [
                'order_id' => $orderId
            ]
        ];
    }
}
