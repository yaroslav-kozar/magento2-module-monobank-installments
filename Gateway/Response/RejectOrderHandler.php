<?php

namespace Kozar\MonobankInstallments\Gateway\Response;

use Magento\Payment\Gateway\Response\HandlerInterface;
use Magento\Sales\Model\Order;
use Kozar\MonobankInstallments\Exception\RejectHandleException;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Service\PaymentTransactionManager;

class RejectOrderHandler implements HandlerInterface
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
     * Handles reject response - closes transaction and cancels order
     *
     * @param array $handlingSubject
     * @param array $response
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function handle(array $handlingSubject, array $response): void
    {
        $order = $handlingSubject['order'] ?? null;

        if (!$order instanceof Order) {
            throw new RejectHandleException('Order must be provided');
        }

        $this->closeTransaction($order);

        $order->setState(Order::STATE_CANCELED);
        $order->setStatus(MonobankHelper::ORDER_STATUS_CANCEL);

        $order->addCommentToStatusHistory(
            'Замовлення скасовано. Банк повідомлено.'
        )->setIsCustomerNotified(false);
    }

    /**
     * Close payment transaction
     *
     * @param Order $order
     * @return void
     */
    private function closeTransaction(Order $order): void
    {
        $payment = $order->getPayment();
        if (!$payment) {
            return;
        }

        $transactionId = $payment->getLastTransId();
        if (!$transactionId) {
            return;
        }

        $transaction = $this->paymentTransactionManager->findTransaction(
            $transactionId,
            $order->getId()
        );

        if ($transaction === null) {
            return;
        }

        $this->paymentTransactionManager->closeTransaction(
            $transactionId,
            $order->getId()
        );
    }
}
