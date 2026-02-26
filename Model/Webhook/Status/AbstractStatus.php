<?php

namespace Kozar\MonobankInstallments\Model\Webhook\Status;

use Magento\Framework\DB\Transaction as DbTransaction;
use Magento\Sales\Api\Data\OrderInterface;
use Kozar\MonobankInstallments\Api\StatusHandlerInterface;
use Kozar\MonobankInstallments\Logger\Logger;
use Kozar\MonobankInstallments\Service\InvoiceManager;
use Kozar\MonobankInstallments\Service\PaymentTransactionManager;

/**
 * @SuppressWarnings(PHPMD.LongVariable)
 */
abstract class  AbstractStatus implements StatusHandlerInterface
{

    /**
     * @param InvoiceManager $invoiceManager
     * @param PaymentTransactionManager $paymentTransactionManager
     * @param DbTransaction $dbTransaction
     * @param Logger $logger
     */
    public function __construct(
        protected readonly InvoiceManager $invoiceManager,
        protected readonly PaymentTransactionManager $paymentTransactionManager,
        protected readonly DbTransaction $dbTransaction,
        protected readonly Logger $logger,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function process(OrderInterface $order, array $response): void
    {
        try {
            /** @var \Magento\Sales\Model\Order $order */
            $transactionSave = $this->dbTransaction->addObject($order);
            $transactionSave->save();
        } catch (\Exception $exception) {
            $this->logger->critical(sprintf(
                'Order %s: failed to save — %s',
                $order->getIncrementId(),
                $exception->getMessage()
            ));
        }
    }

    /**
     * Process order status change
     *
     * @param OrderInterface $order
     * @param string $state
     * @param string $status
     * @return void
     */
    protected function processOrderStatus(OrderInterface $order, string $state, string $status): void
    {
        $order->setState($state);
        $order->setStatus($status);
    }
}
