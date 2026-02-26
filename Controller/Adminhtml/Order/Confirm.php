<?php

namespace Kozar\MonobankInstallments\Controller\Adminhtml\Order;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Payment\Gateway\Command\CommandPoolInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;
use Kozar\MonobankInstallments\Logger\Logger;

class Confirm extends Action
{
    public const string ADMIN_RESOURCE = 'Magento_Sales::sales';

    /**
     * @param Context $context
     * @param OrderRepositoryInterface $orderRepository
     * @param CommandPoolInterface $commandPool
     * @param Logger $logger
     */
    public function __construct(
        Context $context,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly CommandPoolInterface $commandPool,
        private readonly Logger $logger
    ) {
        parent::__construct($context);
    }

    /**
     * Get installment options for current quote
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $orderId = $this->getRequest()->getParam('order_id');
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $resultRedirect->setPath('sales/order/view', ['order_id' => $orderId]);

        try {
            $this->validateOrderId($orderId);

            $order = $this->orderRepository->get($orderId);

            $this->validateOrderStatus($order);

            $payment = $order->getPayment();
            $monobankOrderId = $this->resolveMonobankOrderId($payment);

            $this->commandPool->get('confirm')->execute([
                'order_id' => $monobankOrderId,
                'order' => $order,
            ]);

            $this->messageManager->addSuccessMessage(
                'Monobank було повідомлено про доставку товару. Замовлення підтверджено.'
            );
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Admin confirm error for order ID: %s: %s', $orderId, $e->getMessage()));
            $this->messageManager->addErrorMessage(
                'Помилка підтвердження замовлення в Monobank: ' . $e->getMessage()
            );
        }

        return $resultRedirect;
    }

    /**
     * @param string|null $orderId
     * @return void
     */
    private function validateOrderId(?string $orderId): void
    {
        if (!$orderId) {
            throw new \InvalidArgumentException('ID замовлення не знайдено.');
        }
    }

    /**
     * @param \Magento\Sales\Api\Data\OrderInterface $order
     * @return void
     */
    private function validateOrderStatus(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        if ($order->getStatus() !== MonobankHelper::ORDER_STATUS_PAID) {
            throw new \InvalidArgumentException(
                sprintf('Замовлення повинно мати статус "%s", щоб підтвердити.', MonobankHelper::ORDER_STATUS_PAID)
            );
        }
    }

    /**
     * @param \Magento\Sales\Api\Data\OrderPaymentInterface $payment
     * @return string
     */
    private function resolveMonobankOrderId(\Magento\Sales\Api\Data\OrderPaymentInterface $payment): string
    {
        $monobankOrderId = $payment->getAdditionalInformation('order_id');

        if (!$monobankOrderId) {
            throw new \InvalidArgumentException('Monobank order_id не знайдено в цьому замовленні.');
        }

        return (string) $monobankOrderId;
    }
}
