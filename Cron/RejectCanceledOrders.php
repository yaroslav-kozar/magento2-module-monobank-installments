<?php

namespace Kozar\MonobankInstallments\Cron;

use Magento\Payment\Gateway\Command\CommandPoolInterface;
use Magento\Sales\Api\Data\TransactionInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Kozar\MonobankInstallments\Exception\RejectBuildException;
use Kozar\MonobankInstallments\Exception\RejectHandleException;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Logger\Logger;
use Kozar\MonobankInstallments\Service\PaymentTransactionManager;

class RejectCanceledOrders
{
    /**
     * @param PaymentTransactionManager $paymentTransactionManager
     * @param OrderCollectionFactory $orderCollectionFactory
     * @param OrderRepositoryInterface $orderRepository
     * @param CommandPoolInterface $commandPool
     * @param Logger $logger
     * @SuppressWarnings(PHPMD.LongVariable)
     */
    public function __construct(
        private readonly PaymentTransactionManager $paymentTransactionManager,
        private readonly OrderCollectionFactory $orderCollectionFactory,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly CommandPoolInterface $commandPool,
        private readonly Logger $logger
    ) {
    }

    /**
     * Notify Monobank about admin-canceled orders.
     *
     * The order status canceled_by_manager = admin manually canceled an order.
     *
     * @return void
     */
    public function execute(): void
    {
        try {
            $orders = $this->getCanceledOrders();

            foreach ($orders as $order) {
                try {
                    $this->processOrder($order);
                } catch (\Exception $e) {
                    $this->logger->error(sprintf(
                        'RejectCanceledOrders: Error processing order %s: %s',
                        $order->getIncrementId(),
                        $e->getMessage()
                    ));
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('RejectCanceled CRON error: ' . $e->getMessage());
        }
    }

    /**
     * Get orders with canceled_by_manager status that have open transactions.
     *
     * @return \Magento\Sales\Model\Order[]
     */
    private function getCanceledOrders(): array
    {
        $collection = $this->orderCollectionFactory->create()
            ->addFieldToFilter('status', MonobankHelper::ORDER_STATUS_CANCELED_BY_MANAGER)
            ->setOrder('created_at', 'ASC');

        $validOrders = [];

        /** @var \Magento\Sales\Model\Order $order */
        foreach ($collection->getItems() as $order) {
            $transaction = $this->getOpenTransaction($order);
            if ($transaction) {
                $validOrders[] = $order;
            }
        }

        return $validOrders;
    }

    /**
     * Process a single admin-canceled order:
     * 1. Try to notify Monobank via /api/order/reject
     *    (works if order is still WAITING_FOR_CLIENT or WAITING_FOR_STORE_CONFIRM on their side)
     * 2. If reject API fails (order already timed out / rejected on Monobank side): cancel locally
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function processOrder(\Magento\Sales\Model\Order $order): void
    {
        $payment = $order->getPayment();
        $monobankOrderId = $payment->getAdditionalInformation('order_id');

        if (!$monobankOrderId) {
            $this->cancelLocally($order, 'Немає Monobank order_id, банк не повідомлено.');
            return;
        }

        try {
            $this->commandPool->get('reject')->execute([
                'order_id' => $monobankOrderId,
                'order' => $order
            ]);
            $this->orderRepository->save($order);
        } catch (RejectBuildException $e) {
            $this->logger->warning(sprintf(
                'RejectCanceledOrders: Order %s — помилка формування запиту, банк НЕ повідомлено: %s',
                $order->getIncrementId(),
                $e->getMessage()
            ));
            $this->cancelLocally($order, 'Помилка формування запиту до Monobank — банк не повідомлено.');
        } catch (RejectHandleException $e) {
            $this->logger->warning(sprintf(
                'RejectCanceledOrders: Order %s — запит відправлено, але обробка відповіді впала: %s',
                $order->getIncrementId(),
                $e->getMessage()
            ));
            $this->cancelLocally($order, 'Запит до Monobank відправлено, але обробка відповіді завершилась з помилкою.');
        } catch (\Exception $e) {
            $this->logger->warning(sprintf(
                'RejectCanceledOrders: Order %s reject API failed (%s), canceling locally',
                $order->getIncrementId(),
                $e->getMessage()
            ));
            $this->cancelLocally($order, 'Monobank reject API не спрацював — замовлення вже закрито на боці банку.');
        }
    }

    /**
     * Cancel order locally without calling Monobank reject API.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param string $reason
     * @return void
     */
    private function cancelLocally(\Magento\Sales\Model\Order $order, string $reason): void
    {
        $this->closeOpenTransaction($order);

        if ($order->canCancel()) {
            $order->cancel();
        }

        $order->setState(Order::STATE_CANCELED);
        $order->setStatus(MonobankHelper::ORDER_STATUS_CANCEL);
        $order->addCommentToStatusHistory(
            'Замовлення скасовано локально: ' . $reason
        )->setIsCustomerNotified(false);

        $this->orderRepository->save($order);
    }

    /**
     * Get open (non-closed) transaction for the order.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return TransactionInterface|null
     */
    private function getOpenTransaction(\Magento\Sales\Model\Order $order): ?TransactionInterface
    {
        $payment = $order->getPayment();
        $orderTxnId = (string)$payment->getAdditionalInformation('order_id');

        if (!$orderTxnId) {
            return null;
        }

        $transaction = $this->paymentTransactionManager->findTransaction($orderTxnId . '-auth', (string)$order->getId())
        ?? $this->paymentTransactionManager->findTransaction($orderTxnId, (string)$order->getId());

        return $transaction->getIsClosed() ? null : $transaction;
    }

    /**
     * Close any open transaction for the order.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function closeOpenTransaction(\Magento\Sales\Model\Order $order): void
    {
        $transaction = $this->getOpenTransaction($order);
        if ($transaction) {
            $this->paymentTransactionManager->closeTransaction($transaction->getTransactionId(), $order->getId());
        }
    }
}
