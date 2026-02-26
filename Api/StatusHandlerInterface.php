<?php

namespace Kozar\MonobankInstallments\Api;

use Magento\Sales\Api\Data\OrderInterface;

interface StatusHandlerInterface
{
    /**
     * Process webhook status
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    public function process(OrderInterface $order, array $response): void;
}
