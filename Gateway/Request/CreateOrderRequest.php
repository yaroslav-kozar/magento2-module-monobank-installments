<?php

namespace Kozar\MonobankInstallments\Gateway\Request;

use Laminas\Http\Request;
use InvalidArgumentException;
use Magento\Payment\Gateway\Data\PaymentDataObjectInterface;
use Kozar\MonobankInstallments\Gateway\Request\Data\Helper\Create as OrderRequestBuilder;
use Kozar\MonobankInstallments\Model\Helper\Monobank;

class CreateOrderRequest implements \Magento\Payment\Gateway\Request\BuilderInterface
{
    /**
     * @param OrderRequestBuilder $orderRequestBuilder
     */
    public function __construct(
        private readonly OrderRequestBuilder $orderRequestBuilder
    ) {
    }

    /**
     * Builds gateway request for creating Monobank installment order
     *
     * @param array $buildSubject
     * @return array
     * @throws InvalidArgumentException
     */
    public function build(array $buildSubject): array
    {
        $paymentDO = $this->validateAndExtractPaymentData($buildSubject);
        $payment = $paymentDO->getPayment();

        return [
            'method' => Request::METHOD_POST,
            'path' => Monobank::API_CREATE_ORDER_PATH,
            'body' => $this->orderRequestBuilder->buildRequestBody(
                $payment->getOrder(),
                $payment
            ),
        ];
    }

    /**
     * Validate and extract payment data from build subject
     *
     * @param array $buildSubject
     * @return PaymentDataObjectInterface
     * @throws InvalidArgumentException
     */
    private function validateAndExtractPaymentData(array $buildSubject): PaymentDataObjectInterface
    {
        if (!isset($buildSubject['payment']) ||
            !$buildSubject['payment'] instanceof PaymentDataObjectInterface
        ) {
            throw new InvalidArgumentException('Payment data object should be provided during create order request.');
        }

        return $buildSubject['payment'];
    }
}
