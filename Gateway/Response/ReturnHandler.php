<?php

namespace Kozar\MonobankInstallments\Gateway\Response;

use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Gateway\Helper\SubjectReader;
use Magento\Payment\Gateway\Response\HandlerInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use Kozar\MonobankInstallments\Service\PaymentTransactionManager;

class ReturnHandler implements HandlerInterface
{
    /**
     * @param PaymentTransactionManager $paymentTransactionManager
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly PaymentTransactionManager $paymentTransactionManager
    ) {
    }

    /**
     * Handles return (refund) response.
     *
     * @param array $handlingSubject
     * @param array $response
     * @return void
     * @throws LocalizedException
     */
    public function handle(array $handlingSubject, array $response): void
    {
        $paymentDO = SubjectReader::readPayment($handlingSubject);
        $amount = SubjectReader::readAmount($handlingSubject);

        /** @var Payment $payment */
        $payment = $paymentDO->getPayment();
        /** @var Order $order */
        $order = $payment->getOrder();

        $this->paymentTransactionManager->createRefundTransaction(
            $order,
            $payment,
            $response['body'] ?? []
        );

        $creditmemo = $payment->getCreditmemo();
        $displayAmount = $creditmemo ? $creditmemo->getGrandTotal() : $amount;

        $order->setState(Order::STATE_CLOSED);
        $order->setStatus('closed');

        $order->addCommentToStatusHistory(
            sprintf(
                'Повернення коштів ініційовано через Monobank.' .
                ' Сума: %s %s. Transaction ID: %s. Гроші буде повернено на картку клієнта.',
                number_format((float) $displayAmount, 2),
                $order->getOrderCurrencyCode(),
                $payment->getLastTransId()
            )
        )->setIsCustomerNotified(false);

        // Flag for OrderPlugin to suppress the auto-generated "We refunded X online."
        $order->setData('monobank_suppress_refund_auto_comment', true);
    }
}
