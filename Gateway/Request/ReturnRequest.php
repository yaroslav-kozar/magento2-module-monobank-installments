<?php

namespace Kozar\MonobankInstallments\Gateway\Request;

use Laminas\Http\Request;
use Magento\Payment\Gateway\Helper\SubjectReader;
use Magento\Payment\Gateway\Request\BuilderInterface;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class ReturnRequest implements BuilderInterface
{
    /**
     * Builds gateway request for returning (refunding) Monobank installment order
     *
     * @param array $buildSubject
     * @return array
     */
    public function build(array $buildSubject): array
    {
        $paymentDO = SubjectReader::readPayment($buildSubject);
        $amount = SubjectReader::readAmount($buildSubject);

        $payment = $paymentDO->getPayment();

        $monobankOrderId = $payment->getAdditionalInformation('order_id');

        if (!$monobankOrderId) {
            throw new \InvalidArgumentException('Monobank order_id не встановлено для цього платежу');
        }

        if (!$amount || $amount <= 0) {
            throw new \InvalidArgumentException('Сума повернення повинна бути більше 0');
        }

        $creditmemo = $payment->getCreditmemo();
        $creditmemoId = $creditmemo ? $creditmemo->getIncrementId() : uniqid('refund-');

        return [
            'method' => Request::METHOD_POST,
            'path' => Monobank::API_RETURN_ORDER_PATH,
            'body' => [
                'order_id' => $monobankOrderId,
                'return_money_to_card' => true,
                'store_return_id' => $creditmemoId ?: uniqid('refund-'),
                'sum' => (float) $amount
            ]
        ];
    }
}
