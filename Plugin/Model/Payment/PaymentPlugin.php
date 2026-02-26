<?php

namespace Kozar\MonobankInstallments\Plugin\Model\Payment;

use Magento\Sales\Model\Order\Payment;

class PaymentPlugin
{
    /**
     * @param Payment $subject
     * @param callable $proceed
     * @param \Magento\Sales\Model\Order\Payment\Transaction|null $transaction
     * @param string $message
     * @return void
     */
    public function aroundAddTransactionCommentsToOrder(Payment $subject, callable $proceed, $transaction, $message): void
    {
        if ($subject->getMethod() == 'monobank_installments') {
            $order = $subject->getOrder();
            $order->addCommentToStatusHistory(
                __(
                    'Запит на оплату частинами надіслано до Monobank. ID заявки: %1',
                    $subject->getAdditionalInformation('order_id')
                )
            );
            return;
        }

        $proceed($transaction, $message);
    }
}
