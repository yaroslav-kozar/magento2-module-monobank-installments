<?php

namespace Kozar\MonobankInstallments\Plugin\Sales\Block\Adminhtml\Order;

use Magento\Sales\Block\Adminhtml\Order\View;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;

class ViewPlugin
{
    /**
     * @param View $subject
     * @return void
     */
    public function beforeSetLayout(View $subject): void
    {
        $order = $subject->getOrder();

        if ($order->getStatus() !== MonobankHelper::ORDER_STATUS_PAID) {
            return;
        }

        if ($order->getPayment()->getMethod() !== 'monobank_installments') {
            return;
        }

        $confirmUrl = $subject->getUrl(
            'monobank_installments/order/confirm',
            ['order_id' => $order->getId()]
        );

        $message = 'Ви підтверджуєте видачу товару? Після цього Monobank спише кошти з клієнта та активує розстрочку.';
        $subject->addButton(
            'monobank_confirm',
            [
                'label' => 'Підтвердити видачу товару (Monobank)',
                'onclick' => "confirmSetLocation('{$message}', '{$confirmUrl}')",
                'class' => 'primary'
            ]
        );
    }
}
