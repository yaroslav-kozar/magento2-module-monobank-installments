<?php

namespace Kozar\MonobankInstallments\Model\Webhook\Status;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;

class Fail extends AbstractStatus
{
    /**
     * Sub-statuses that should result in canceled status
     */
    private const array CANCEL_SUBSTATUSES = [
        MonobankHelper::SUBSTATUS_REJECTED_BY_CLIENT,
        MonobankHelper::SUBSTATUS_REJECTED_BY_STORE
    ];

    /**
     * Process FAIL webhook status
     *
     * @param OrderInterface $order
     * @param array $response
     * @return void
     */
    public function process(OrderInterface $order, array $response): void
    {
        $subStatus = $response['order_sub_state'] ?? '';

        if (in_array($subStatus, self::CANCEL_SUBSTATUSES)) {
            if ($order->canCancel()) {
                $this->paymentTransactionManager->closeTransaction(
                    $order->getPayment()->getLastTransId(),
                    (int)$order->getId()
                );
                $order->cancel();
            }
            $this->processOrderStatus(
                $order,
                Order::STATE_CANCELED,
                MonobankHelper::ORDER_STATUS_CANCEL
            );
        } else {
            $this->processOrderStatus(
                $order,
                Order::STATE_PROCESSING,
                MonobankHelper::ORDER_STATUS_ERROR
            );
        }

        $errorMessage = $this->getErrorMessage($subStatus);
        $order->addCommentToStatusHistory(
            'Помилка оплати розстрочкою Monobank: ' . $errorMessage
        )->setIsCustomerNotified(false);

        parent::process($order, $response);
    }

    /**
     * Get human-readable error message for sub_status
     *
     * @param string $subStatus
     * @return string
     */
    private function getErrorMessage(string $subStatus): string
    {
        return match ($subStatus) {
            MonobankHelper::SUBSTATUS_CLIENT_NOT_FOUND =>
            'Клієнта не знайдено або він не є клієнтом Монобанку. Рекомендація: Перевірити формат номера телефону.',

            MonobankHelper::SUBSTATUS_EXCEEDED_SUM_LIMIT =>
            'Клієнт перевищив ліміт на ПЧ. Рекомендація: Зменшити суму замовлення або використати інший спосіб оплати.',

            MonobankHelper::SUBSTATUS_EXISTS_OTHER_OPEN_ORDER =>
            'У клієнта є інше незавершене замовлення в ПЧ. Рекомендація: Почекати 15 хвилин або попросити клієнта скасувати існуюче замовлення.',

            MonobankHelper::SUBSTATUS_CLIENT_PUSH_TIMEOUT =>
            'Клієнт не відповів протягом 15 хвилин. Рекомендація: Зв\'язатися з клієнтом або повторити заявку.',

            MonobankHelper::SUBSTATUS_REJECTED_BY_CLIENT =>
            'Клієнт відхилив заявку ПЧ. Замовлення автоматично закрито.',

            MonobankHelper::SUBSTATUS_REJECTED_BY_STORE =>
            'Магазин скасував замовлення. Замовлення автоматично закрито.',

            MonobankHelper::SUBSTATUS_RESTRICTED_BY_RISKS =>
            'Обмеження системи управління ризиками. Рекомендація: Зв\'язатися з підтримкою для деталей.',

            MonobankHelper::SUBSTATUS_NOT_ENOUGH_MONEY_FOR_INIT_DEBIT =>
            'Недостатньо коштів для першого платежу. Рекомендація: Клієнт повинен поповнити картку.',

            MonobankHelper::SUBSTATUS_PAY_PARTS_ARE_NOT_ACCEPTABLE =>
            'Неприйнятна кількість платежів зі сторони магазину. Рекомендація: Зв\'язатися з підтримкою для деталей.',

            MonobankHelper::SUBSTATUS_FRAUD_REJECTED =>
            'Замовлення відхилено системою запобігання шахрайству. Рекомендація: Зв\'язатися з підтримкою для деталей.',

            MonobankHelper::SUBSTATUS_FAIL =>
            'Внутрішня помилка банку. Рекомендація: Повторити подання заявки через 5 хв.',

            default => sprintf('Невідома помилка: %s', $subStatus)
        };
    }
}
