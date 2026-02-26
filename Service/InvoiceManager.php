<?php

namespace Kozar\MonobankInstallments\Service;

use Magento\Framework\DB\Transaction;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Service\InvoiceService;
use Kozar\MonobankInstallments\Logger\Logger;

class InvoiceManager
{
    /**
     * @param InvoiceService $invoiceService
     * @param Transaction $dbTransaction
     * @param Logger $logger
     */
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly Transaction $dbTransaction,
        private readonly Logger $logger,
    ) {
    }

    /**
     * Create invoice for the order
     *
     * @param OrderInterface $order
     * @param bool $payInvoice
     * @return Invoice|null
     * @SuppressWarnings("php:S1142")
     */
    public function createInvoice(OrderInterface $order, bool $payInvoice = false): ?Invoice
    {
        /** @var \Magento\Sales\Model\Order $order */
        if ($order->hasInvoices()) {
            /** @var \Magento\Sales\Model\Order\Invoice */
            return $order->getInvoiceCollection()->getFirstItem();
        }

        if (!$order->canInvoice()) {
            $this->logger->warning(sprintf(
                'Order %s cannot be invoiced (state: %s, status: %s)',
                $order->getIncrementId(),
                $order->getState(),
                $order->getStatus()
            ));
            return null;
        }

        try {
            $invoice = $this->invoiceService->prepareInvoice($order);
            $invoice->register();
            if ($payInvoice) {
                $invoice->pay();
            }

            $this->dbTransaction
                ->addObject($invoice)
                ->addObject($order)
                ->save();

            return $invoice;
        } catch (\Exception $e) {
            $this->logger->error(sprintf(
                'Failed to create invoice for order %s: %s',
                $order->getIncrementId(),
                $e->getMessage()
            ));

            $order->addCommentToStatusHistory(
                'Помилка створення інвойсу: ' . $e->getMessage()
            )->setIsCustomerNotified(false);
        }

        return null;
    }
}
