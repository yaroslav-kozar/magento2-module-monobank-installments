<?php

namespace Kozar\MonobankInstallments\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Payment\Gateway\Command\CommandPoolInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\TransactionRepositoryInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Logger\Logger;

class CheckPendingOrders
{
    /**
     * Minutes after order creation before polling begins.
     * Gives time for webhook to arrive (usually within seconds).
     */
    private const int PENDING_TIME_THRESHOLD_MINUTES = 3;

    /**
     * Maximum number of polling attempts before giving up.
     */
    private const int MAX_CHECK_ATTEMPTS = 20;

    /**
     * Maximum orders to process per cron run (prevent timeouts).
     */
    private const int ORDERS_PER_RUN = 10;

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
     * Polling fallback: check pending orders whose webhook may not have arrived.
     *
     * @return void
     */
    public function execute(): void
    {
        try {
            $orders = $this->getPendingOrders();

            foreach ($orders as $order) {
                try {
                    $this->processOrder($order);
                } catch (\Exception $e) {
                    $this->logger->error(sprintf(
                        'CheckPendingOrders: Error processing order %s: %s',
                        $order->getIncrementId(),
                        $e->getMessage()
                    ));
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('CheckPendingOrders CRON error: ' . $e->getMessage());
        }
    }

    /**
     * Get pending orders older than threshold, limited per run.
     *
     * @return \Magento\Sales\Model\Order[]
     */
    private function getPendingOrders(): array
    {
        $thresholdDate = $this->dateTime->gmtDate(
            'Y-m-d H:i:s',
            strtotime('-' . self::PENDING_TIME_THRESHOLD_MINUTES . ' minutes')
        );

        $collection = $this->orderCollectionFactory->create()
            ->addFieldToFilter('status', MonobankHelper::ORDER_STATUS_PENDING)
            ->addFieldToFilter('created_at', ['lt' => $thresholdDate])
            ->setOrder('created_at', 'ASC')
            ->setPageSize(self::ORDERS_PER_RUN);

        return $collection->getItems();
    }

    /**
     * Process a single pending order:
     * - Skip if Monobank order_id not received yet
     * - Stop polling after MAX_CHECK_ATTEMPTS
     * - Call /api/order/state; handler updates order if state changed
     * - Update attempt counter only if order is still pending (not handled by check)
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function processOrder(\Magento\Sales\Model\Order $order): void
    {
        $payment = $order->getPayment();
        $monobankOrderId = $payment->getAdditionalInformation('order_id');

        if (!$monobankOrderId) {
            $this->logger->debug(sprintf(
                'CheckPendingOrders: Order %s has no Monobank order_id yet, skipping',
                $order->getIncrementId()
            ));
            return;
        }

        $attempts = (int)($payment->getAdditionalInformation('check_attempts') ?? 0);

        if ($attempts >= self::MAX_CHECK_ATTEMPTS) {
            $this->logger->info(sprintf(
                'CheckPendingOrders: Order %s reached max attempts (%d), closing transaction',
                $order->getIncrementId(),
                self::MAX_CHECK_ATTEMPTS
            ));
            $this->closeOrderTransaction($order, (string) $monobankOrderId);
            return;
        }

        try {
            $this->commandPool->get('check_state')->execute([
                'order_id' => $monobankOrderId,
                'order' => $order
            ]);
        } catch (\Exception $e) {
            $this->logger->error(sprintf(
                'CheckPendingOrders: Order %s check_state API error: %s',
                $order->getIncrementId(),
                $e->getMessage()
            ));
        }

        if ($order->getStatus() === MonobankHelper::ORDER_STATUS_PENDING) {
            $payment->setAdditionalInformation('check_attempts', $attempts + 1);
            $payment->setAdditionalInformation(
                'last_check_at',
                $this->dateTime->gmtDate('Y-m-d H:i:s')
            );
            $this->orderRepository->save($order);
        }
    }

    /**
     * Close the TYPE_ORDER transaction when max attempts are reached.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param string $monobankOrderId
     * @return void
     */
    private function closeOrderTransaction(\Magento\Sales\Model\Order $order, string $monobankOrderId): void
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('txn_id', $monobankOrderId)
            ->addFilter('order_id', $order->getId())
            ->create();

        $transactions = $this->transactionRepository->getList($searchCriteria);

        if ($transactions->getTotalCount() > 0) {
            /** @var  \Magento\Sales\Model\Order\Payment\Transaction $transaction */
            $transaction = $transactions->getFirstItem();
            if (!$transaction->getIsClosed()) {
                $transaction->setIsClosed(true);
                $this->transactionRepository->save($transaction);
            }
        }
    }
}
