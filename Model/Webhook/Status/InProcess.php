<?php

namespace Kozar\MonobankInstallments\Model\Webhook\Status;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class InProcess extends AbstractStatus
{
    /**
     * Process IN_PROCESS webhook status
     *
     * Handles intermediate states while order is being processed
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    public function process(OrderInterface $order, array $response): void
    {
        $subStatus = $response['order_sub_state'] ?? '';

        switch ($subStatus) {
            case MonobankHelper::SUBSTATUS_WAITING_FOR_CLIENT:
                $this->processWaitingForClient($order);
                break;

            case MonobankHelper::SUBSTATUS_WAITING_FOR_STORE_CONFIRM:
                $this->processWaitingForStoreConfirm($order, $response);
                break;

            default:
                $this->processDefault($order, $subStatus);
        }

        parent::process($order, $response);
    }

    /**
     * Process WAITING_FOR_CLIENT sub-status
     *
     * Client hasn't confirmed the installment request in the app yet
     *
     * @param OrderInterface $order
     * @return void
     */
    private function processWaitingForClient(OrderInterface $order): void
    {
        $order->addCommentToStatusHistory(
            'Очікується підтвердження клієнтом заявки на розстрочку в додатку Monobank.'
        )->setIsCustomerNotified(false);
    }

    /**
     * Process WAITING_FOR_STORE_CONFIRM sub-status
     *
     * Client confirmed the installment request in the app
     * Money is RESERVED by bank, store can prepare/ship goods
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    private function processWaitingForStoreConfirm(OrderInterface $order, array $response): void
    {
        try {
            $this->paymentTransactionManager->createAuthTransaction($order, $response);
            $this->invoiceManager->createInvoice($order);

            $this->processOrderStatus(
                $order,
                Order::STATE_PROCESSING,
                MonobankHelper::ORDER_STATUS_PAID
            );

            $order->addCommentToStatusHistory(
                'Клієнт підтвердив заявку на розстрочку. ' .
                'Гроші резервовані банком. Інвойс створено. Очікується підтвердження видачі товару.'
            )->setIsCustomerNotified(false);
        } catch (\Exception $exception) {
            $this->logger->error(sprintf(
                'Order %s: WAITING_FOR_STORE_CONFIRM processing failed — %s',
                $order->getIncrementId(),
                $exception->getMessage()
            ));
            $order->addCommentToStatusHistory(
                'Щось пішло не так під час створення інвойсу, перегляньте логи.'
            )->setIsCustomerNotified(false);
        }
    }

    /**
     * Process unknown sub-status
     *
     * @param OrderInterface $order
     * @param string $subStatus
     * @return void
     */
    private function processDefault(OrderInterface $order, string $subStatus): void
    {
        $order->addCommentToStatusHistory(
            'Отримано невідомий проміжний статус IN_PROCESS: ' . $subStatus
        )->setIsCustomerNotified(false);
    }
}
