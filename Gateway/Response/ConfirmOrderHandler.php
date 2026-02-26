<?php

namespace Kozar\MonobankInstallments\Gateway\Response;

use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Gateway\Response\HandlerInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Service\InvoiceManager;
use Kozar\MonobankInstallments\Service\PaymentTransactionManager;
use Magento\Framework\DB\Transaction as DbTransaction;

class ConfirmOrderHandler implements HandlerInterface
{
    /**
     * @param InvoiceManager $invoiceManager
     * @param PaymentTransactionManager $paymentTransactionManager
     * @param DbTransaction $dbTransaction
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly InvoiceManager $invoiceManager,
        private readonly PaymentTransactionManager $paymentTransactionManager,
        private readonly DbTransaction $dbTransaction
    ) {
    }

    /**
     * Handle confirm order response from Monobank.
     *
     * Creates capture transaction, pays invoice and sets order to processing state.
     *
     * @param array $handlingSubject
     * @param array $response
     * @return void
     * @throws LocalizedException
     * @throws \Exception
     */
    public function handle(array $handlingSubject, array $response): void
    {
        $order = $this->extractOrder($handlingSubject);
        $invoice = $this->processInvoice($order);
        $this->paymentTransactionManager->createCaptureTransaction(
            $order,
            $response['body'],
            $invoice
        );

        $order->setState(Order::STATE_PROCESSING);
        $order->setStatus(MonobankHelper::ORDER_STATUS_CONFIRMED);

        $order->addCommentToStatusHistory(
            'Банк повідомлено про видачу товару. Оплату підтверджено.'
        )->setIsCustomerNotified(false);

        $this->dbTransaction
            ->addObject($invoice)
            ->addObject($order)
            ->save();
    }

    /**
     * Extract and validate order object from handling subject.
     *
     * @param array $handlingSubject
     * @return Order
     * @throws \InvalidArgumentException
     */
    private function extractOrder(array $handlingSubject): Order
    {
        $order = $handlingSubject['order'] ?? null;

        if (!$order instanceof Order || !$order->getId()) {
            throw new \InvalidArgumentException('Не знайдено об\'єкт замовлення після confirm order.');
        }

        return $order;
    }

    /**
     * Find and pay invoice or create a new one if order can be invoiced.
     *
     * @param Order $order
     * @return Invoice
     * @throws LocalizedException
     */
    private function processInvoice(Order $order): Invoice
    {
        $invoice = $this->invoiceManager->createInvoice($order, true);
        if (!$invoice) {
            throw new LocalizedException(
                __('Замовлення не може бути виставлене до рахунку і не має жодних рахунків.')
            );
        }
        return $invoice->pay();
    }
}
