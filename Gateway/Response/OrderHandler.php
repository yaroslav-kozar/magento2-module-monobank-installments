<?php

namespace Kozar\MonobankInstallments\Gateway\Response;

use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Gateway\Response\HandlerInterface;
use Magento\Payment\Gateway\Helper\SubjectReader;
use Magento\Sales\Model\Order\Payment;
use Magento\Sales\Model\Order\Payment\Transaction;
use Kozar\MonobankInstallments\Model\Helper\General;
use Kozar\MonobankInstallments\Logger\Logger;

class OrderHandler implements HandlerInterface
{
    /**
     * @param General $generalHelper
     * @param Logger $logger
     */
    public function __construct(
        private readonly General $generalHelper,
        private readonly Logger $logger
    ) {
    }

    /**
     * Handles response
     *
     * @param array $handlingSubject
     * @param array $response
     * @return void
     * @throws LocalizedException
     */
    public function handle(array $handlingSubject, array $response): void
    {
        $paymentDO = SubjectReader::readPayment($handlingSubject);
        /** @var Payment $payment */
        $payment = $paymentDO->getPayment();

        /** @var \Magento\Sales\Model\Order $order */
        $order = $payment->getOrder();
        $order->setIncrementId($this->generalHelper->getOrderIncrementId($order));
        $order->setCustomerNoteNotify(false);

        $monobankOrderId = $response['body']['order_id'] ?? null;

        if (!$monobankOrderId) {
            $this->logger->critical(
                sprintf('OrderHandler: Monobank order_id not found in response for Magento order ID: %s.', $order->getIncrementId())
            );
            throw new LocalizedException(__('Please reload the page and try again.'));
        }

        $payment->setAdditionalInformation('order_id', $monobankOrderId);
        $payment->setTransactionId($monobankOrderId)->setLastTransId($monobankOrderId);
        $payment->setIsTransactionClosed(false);
        // phpcs:ignore
        $payment->setTransactionAdditionalInfo(
            Transaction::RAW_DETAILS,
            ['monobank_order_id' => $monobankOrderId]
        );
    }
}
