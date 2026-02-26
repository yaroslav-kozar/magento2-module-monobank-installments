<?php

namespace Kozar\MonobankInstallments\Gateway\Response;

use Magento\Payment\Gateway\Response\HandlerInterface;
use Magento\Sales\Model\Order;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Model\Webhook\StatusCommandPool;
use Kozar\MonobankInstallments\Logger\Logger;

class CheckPaidHandler implements HandlerInterface
{
    /**
     * @param StatusCommandPool $statusCommandPool
     * @param Logger $logger
     */
    public function __construct(
        private readonly StatusCommandPool $statusCommandPool,
        private readonly Logger $logger
    ) {
    }

    /**
     * Handles /api/order/state polling response.
     *
     * Delegates to the same webhook status handlers — guarantees identical behavior.
     *
     * @param array $handlingSubject
     * @param array $response
     * @return void
     */
    public function handle(array $handlingSubject, array $response): void
    {
        $order = $handlingSubject['order'] ?? null;

        if (!$order instanceof Order) {
            throw new \InvalidArgumentException('Order must be provided');
        }

        if ($order->getStatus() !== MonobankHelper::ORDER_STATUS_PENDING) {
            return;
        }

        $state = $response['body']['state'] ?? '';

        if (!$state) {
            $this->logger->warning(sprintf(
                'CheckPaidHandler: Order %s — empty state in polling response',
                $order->getIncrementId()
            ));
            return;
        }

        $this->logger->notice(sprintf(
            'CheckPaidHandler: Order %s — response body: %s',
            $order->getIncrementId(),
            //phpcs:ignore Magento2.Functions.DiscouragedFunction
            print_r($response['body'], true)
        ));

        try {
            $this->statusCommandPool
                ->get($state)
                ->process($order, $response['body']);
        } catch (\Exception $e) {
            $this->logger->error(sprintf(
                'CheckPaidHandler: Order %s — handler error for state "%s": %s',
                $order->getIncrementId(),
                $state,
                $e->getMessage()
            ));
        }
    }
}
