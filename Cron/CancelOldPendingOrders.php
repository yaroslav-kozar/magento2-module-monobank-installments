<?php

namespace Kozar\MonobankInstallments\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Payment\Gateway\Command\CommandPoolInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\TransactionRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Logger\Logger;

class CancelOldPendingOrders
{
    /**
     * Orders still pending after this many minutes are considered stuck.
     * By this time Monobank has already sent CLIENT_PUSH_TIMEOUT (after 15 min),
     * and polling should have handled it. This is the last-resort cleanup.
     */
    private const int PENDING_TIME_THRESHOLD_MINUTES = 30;

    /**
     * @param DateTime $dateTime
     * @param OrderCollectionFactory $orderCollectionFactory
     * @param OrderRepositoryInterface $orderRepository
     * @param TransactionRepositoryInterface $transactionRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param CommandPoolInterface $commandPool
     * @param Logger $logger
     */
    public function __construct(
        private readonly DateTime $dateTime,
        private readonly OrderCollectionFactory $orderCollectionFactory,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly CommandPoolInterface $commandPool,
        private readonly Logger $logger
    ) {
    }

    /**
     * Last-resort cleanup for orders stuck in pending for 30+ minutes.
     *
     * @return void
     */
    public function execute(): void
    {
        try {
            $orders = $this->getOldPendingOrders();

            foreach ($orders as $order) {
                try {
                    $this->processOrder($order);
                } catch (\Exception $e) {
                    $this->logger->error(sprintf(
                        'CancelOldPendingOrders: Error processing order %s: %s',
                        $order->getIncrementId(),
                        $e->getMessage()
                    ));
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('CancelOldPending CRON error: ' . $e->getMessage());
        }
    }

    /**
     * Get orders still in pending status after the threshold.
     *
     * @return \Magento\Sales\Model\Order[]
     */
    private function getOldPendingOrders(): array
    {
        $thresholdDate = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            strtotime('-' . self::PENDING_TIME_THRESHOLD_MINUTES . ' minutes')
        );

        $collection = $this->orderCollectionFactory->create()
            ->addFieldToFilter('status', MonobankHelper::ORDER_STATUS_PENDING)
            ->addFieldToFilter('created_at', ['lt' => $thresholdDate])
            ->setOrder('created_at', 'ASC');

        return $collection->getItems();
    }

    /**
     * For a stuck pending order:
     * 1. If no Monobank order_id: cancel locally (Monobank never responded)
     * 2. Try /api/order/state — handler will update order if Monobank has a terminal state
     * 3. If order is still pending after check: cancel locally
     *    (Monobank already timed out this order, calling reject would fail)
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function processOrder(\Magento\Sales\Model\Order $order): void
    {
        $payment = $order->getPayment();
        $monobankOrderId = $payment->getAdditionalInformation('order_id');

        if (!$monobankOrderId) {
            // Monobank never received or responded to this order
            $this->logger->info(sprintf(
                'CancelOldPendingOrders: Order %s has no Monobank order_id, canceling locally',
                $order->getIncrementId()
            ));
            $this->cancelLocally($order, 'Monobank не відповів на запит для цього замовлення.');
            return;
        }

        // Try to get real current state — CheckPaidHandler will handle FAIL and WAITING_FOR_STORE_CONFIRM
        try {
            $this->commandPool->get('check_state')->execute([
                'order_id' => $monobankOrderId,
                'order'    => $order
            ]);
        } catch (\Exception $e) {
            $this->logger->warning(sprintf(
                'CancelOldPendingOrders: Order %s check_state failed (%s), will cancel locally',
                $order->getIncrementId(),
                $e->getMessage()
            ));
        }

        // Reload to get the current state after handler may have updated it
        $freshOrder = $this->orderRepository->get($order->getId());
        if ($freshOrder->getStatus() !== MonobankHelper::ORDER_STATUS_PENDING) {
            // Handler already dealt with it (FAIL → canceled, WAITING_FOR_STORE_CONFIRM → paid)
            return;
        }

        // Still pending — Monobank already timed out this order on their side.
        // Calling reject would fail (order is in terminal FAIL state on Monobank side).
        // Cancel locally only.
        $this->logger->info(sprintf(
            'CancelOldPendingOrders: Order %s still pending after 30 min + state check, canceling locally',
            $order->getIncrementId()
        ));
        $this->cancelLocally(
            $freshOrder,
            sprintf(
                'відповідь від Monobank не надійшла протягом %d хвилин.',
                self::PENDING_TIME_THRESHOLD_MINUTES
            )
        );
    }

    /**
     * Cancel order locally without calling Monobank reject API.
     * Used when Monobank has already closed the order on their side.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param string $reason
     * @return void
     */
    private function cancelLocally(\Magento\Sales\Model\Order $order, string $reason): void
    {
        if ($order->canCancel()) {
            $order->cancel();
        }

        $order->setState(Order::STATE_CANCELED);
        $order->setStatus(MonobankHelper::ORDER_STATUS_CANCEL);
        $order->addCommentToStatusHistory(
            'Автоматичне скасування: ' . $reason
        )->setIsCustomerNotified(false);

        // Close the transaction if open
        $this->closeTransaction($order);

        $this->orderRepository->save($order);
    }

    /**
     * Close the open TYPE_ORDER transaction for this order.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function closeTransaction(\Magento\Sales\Model\Order $order): void
    {
        $monobankOrderId = $order->getPayment()->getAdditionalInformation('order_id');
        if (!$monobankOrderId) {
            return;
        }

        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('txn_id', $monobankOrderId)
            ->addFilter('order_id', $order->getId())
            ->create();

        $transactions = $this->transactionRepository->getList($searchCriteria);

        if ($transactions->getTotalCount() > 0) {
            $transaction = $transactions->getFirstItem();
            if (!$transaction->getIsClosed()) {
                $transaction->setIsClosed(true);
                $this->transactionRepository->save($transaction);
            }
        }
    }
}
