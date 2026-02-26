<?php

namespace Kozar\MonobankInstallments\Model\Webhook\Status;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;

class Success extends AbstractStatus
{
    /**
     * Process SUCCESS webhook status.
     *
     * Handles final successful states from Monobank.
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    public function process(OrderInterface $order, array $response): void
    {
        $subStatus = $response['order_sub_state'] ?? '';

        switch ($subStatus) {
            case MonobankHelper::SUBSTATUS_ACTIVE:
                $this->processActive($order, $response);
                break;

            case MonobankHelper::SUBSTATUS_DONE:
                $this->processDone($order, $response);
                break;

            case MonobankHelper::SUBSTATUS_RETURNED:
                $this->processReturned($order);
                break;

            default:
                $this->processDefault($order, $subStatus);
        }

        parent::process($order, $response);
    }

    /**
     * ACTIVE: goods delivered, money transferred to store.
     *
     * Create invoice and capture transaction if they were not created earlier.
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    private function processActive(OrderInterface $order, array $response): void
    {
        $invoice = $this->invoiceManager->createInvoice($order, true);
        $this->paymentTransactionManager->createCaptureTransaction($order, $response, $invoice);

        $this->processOrderStatus(
            $order,
            Order::STATE_PROCESSING,
            MonobankHelper::ORDER_STATUS_CONFIRMED
        );

        $order->addCommentToStatusHistory(
            'Заявка успішна, товар передано клієнтові, гроші надіслано магазину. Фінальний статус за заявкою.'
        )->setIsCustomerNotified(false);
    }

    /**
     * DONE: installment plan fully paid by client.
     *
     * Create invoice and capture transaction if they were not created earlier.
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    private function processDone(OrderInterface $order, array $response): void
    {
        $invoice = $this->invoiceManager->createInvoice($order, true);
        $this->paymentTransactionManager->createCaptureTransaction($order, $response, $invoice);

        $this->processOrderStatus(
            $order,
            Order::STATE_PROCESSING,
            MonobankHelper::ORDER_STATUS_CONFIRMED
        );

        $order->addCommentToStatusHistory(
            'Заявка успішна, товар передано клієнтові, гроші надіслано магазину, ПЧ погашено клієнтом.'
        )->setIsCustomerNotified(false);
    }

    /**
     * RETURNED: product return accepted, money refunded to client.
     *
     * No state change — just record the event.
     *
     * @param OrderInterface $order
     * @return void
     */
    private function processReturned(OrderInterface $order): void
    {
        $order->addCommentToStatusHistory(
            'Магазином прийнято повернення товару, гроші перераховано клієнтові.'
        )->setIsCustomerNotified(false);
    }

    /**
     * Unknown SUCCESS sub-status.
     *
     * @param OrderInterface $order
     * @param string $subStatus
     * @return void
     */
    private function processDefault(OrderInterface $order, string $subStatus): void
    {
        $order->addCommentToStatusHistory(
            'У замовленні прийшов невідомий SUCCESS статус: ' . $subStatus . '.'
        )->setIsCustomerNotified(false);
    }
}
