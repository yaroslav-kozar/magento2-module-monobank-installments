<?php

namespace Kozar\MonobankInstallments\Service;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\TransactionInterface;
use Magento\Sales\Api\TransactionRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Payment\Transaction;
use Magento\Sales\Model\Order\Payment\Transaction\BuilderInterface as TransactionBuilder;

class PaymentTransactionManager
{
    /**
     * @param TransactionBuilder $transactionBuilder
     * @param TransactionRepositoryInterface $transactionRepository
     * @param ResourceConnection $resourceConnection
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     */
    public function __construct(
        private readonly TransactionBuilder $transactionBuilder,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly ResourceConnection $resourceConnection,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * Create AUTH transaction and close the original order transaction.
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    public function createAuthTransaction(OrderInterface $order, array $response): void
    {
        $payment = $order->getPayment();
        $orderTxnId = $payment->getLastTransId();
        $authTxnId = $orderTxnId . '-auth';

        if ($this->findTransaction($authTxnId, (string)$order->getId()) !== null) {
            return;
        }

        $payment->setParentTransactionId($orderTxnId);
        $payment->setTransactionId($authTxnId);
        $payment->setLastTransId($authTxnId);

        $authTransaction = $this->transactionBuilder
            ->setPayment($payment)
            ->setOrder($order)
            ->setTransactionId($authTxnId)
            ->build(Transaction::TYPE_AUTH);

        $authTransaction->setIsClosed(false);
        $authTransaction->setAdditionalInformation(Transaction::RAW_DETAILS, $response);

        $this->transactionRepository->save($authTransaction);
        $this->closeTransaction($orderTxnId, (int)$order->getId());
    }

    /**
     * Create CAPTURE transaction and close its parent.
     *
     * @param OrderInterface $order
     * @param array $response
     * @param Invoice|null $invoice
     * @return void
     */
    public function createCaptureTransaction(
        OrderInterface $order,
        array $response,
        ?Invoice $invoice = null
    ): void {
        $payment = $order->getPayment();
        $orderTxnId = (string)$payment->getAdditionalInformation('order_id');
        $captureTxnId = $orderTxnId . '-capture';

        if ($this->findTransaction($captureTxnId, (string)$order->getId()) !== null) {
            return;
        }

        $parentTransaction = $this->findParentForCapture($order, $orderTxnId);
        $parentTxnId = $parentTransaction ? (string)$parentTransaction->getTxnId() : $orderTxnId;

        $payment->setParentTransactionId($parentTxnId);
        $payment->setTransactionId($captureTxnId);
        $payment->setLastTransId($captureTxnId);

        $builder = $this->transactionBuilder
            ->setPayment($payment)
            ->setOrder($order)
            ->setTransactionId($captureTxnId);

        if ($invoice && $invoice->getId()) {
            $builder->setSalesDocument($invoice);
        }

        $captureTransaction = $builder->build(Transaction::TYPE_CAPTURE);
        $captureTransaction->setIsClosed(true);
        $captureTransaction->setAdditionalInformation(Transaction::RAW_DETAILS, $response);

        if ($parentTransaction) {
            $captureTransaction->setData('parent_id', $parentTransaction->getTransactionId());
        }

        $this->transactionRepository->save($captureTransaction);
        $this->closeTransaction($parentTxnId, (int)$order->getId());
    }

    /**
     * @param OrderInterface $order
     * @param \Magento\Sales\Model\Order\Payment $payment
     * @param array $response
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function createRefundTransaction(
        OrderInterface $order,
        \Magento\Sales\Model\Order\Payment $payment,
        array $response
    ): void {
        $refundTransaction = $this->transactionBuilder
            ->setPayment($payment)
            ->setOrder($order)
            ->setTransactionId((string) $payment->getAdditionalInformation('order_id') . '-refund')
            ->setSalesDocument($payment->getCreditmemo())
            ->build(Transaction::TYPE_REFUND);

        if ($refundTransaction) {
            $refundTransaction->setIsClosed(true);
            $refundTransaction->setAdditionalInformation(
                Transaction::RAW_DETAILS,
                $response
            );

            $captureTransaction = $this->findTransaction(
                (string) $payment->getAdditionalInformation('order_id') . '-capture',
                (string)$order->getId()
            );

            if ($captureTransaction) {
                $refundTransaction->setData('parent_id', $captureTransaction->getTransactionId());
            }

            // Prevent Payment::refund() from creating a duplicate transaction.
            $payment->setSkipTransactionCreation(true);
        }
    }

    /**
     * Close a transaction by txn_id and order_id.
     */
    public function closeTransaction(string $txnId, int $orderId): void
    {
        $this->resourceConnection->getConnection()->update(
            $this->resourceConnection->getTableName('sales_payment_transaction'),
            ['is_closed' => 1],
            ['txn_id = ?' => $txnId, 'order_id = ?' => $orderId, 'is_closed = ?' => 0]
        );
    }

    /**
     * Prefer AUTH transaction as capture parent; fall back to the original order transaction.
     *
     * @param OrderInterface $order
     * @param string $orderTxnId
     * @return TransactionInterface|null
     */
    private function findParentForCapture(OrderInterface $order, string $orderTxnId): ?TransactionInterface
    {
        return $this->findTransaction($orderTxnId . '-auth', (string)$order->getId())
            ?? $this->findTransaction($orderTxnId, (string)$order->getId());
    }

    /**
     * @param string $txnId
     * @param string $orderId
     * @return TransactionInterface|null
     */
    public function findTransaction(string $txnId, string $orderId): ?TransactionInterface
    {
        $result = $this->transactionRepository->getList(
            $this->searchCriteriaBuilder
                ->addFilter('txn_id', $txnId)
                ->addFilter('order_id', $orderId)
                ->create()
        );

        if ($result->getTotalCount() === 0) {
            return null;
        }

        $items = $result->getItems();
        return $items[array_key_first($items)];
    }
}
