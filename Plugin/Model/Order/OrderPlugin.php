<?php

namespace Kozar\MonobankInstallments\Plugin\Model\Order;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Status\History;
use Magento\Sales\Model\Order\Status\HistoryFactory;

class OrderPlugin
{
    /**
     * @param HistoryFactory $historyFactory
     */
    public function __construct(
        private readonly HistoryFactory $historyFactory
    ) {
    }

    /**
     * Suppress the auto-generated "We refunded X online." comment added by Payment::refund()
     *
     * @param Order $subject
     * @param callable $proceed
     * @param mixed $comment
     * @param bool|string $status
     * @return History
     */
    public function aroundAddStatusHistoryComment(
        Order $subject,
        callable $proceed,
        $comment,
        $status = false
    ): History {
        if ($subject->getData('monobank_suppress_refund_auto_comment')) {
            $subject->unsetData('monobank_suppress_refund_auto_comment');

            return $this->historyFactory->create()
                ->setStatus($status ?: $subject->getStatus())
                ->setComment($comment)
                ->setEntityName('order');
        }

        return $proceed($comment, $status);
    }
}
