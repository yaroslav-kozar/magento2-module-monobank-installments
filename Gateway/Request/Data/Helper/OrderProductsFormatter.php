<?php

namespace Kozar\MonobankInstallments\Gateway\Request\Data\Helper;

class OrderProductsFormatter
{
    /**
     * Format order items for Monobank installments API
     *
     * @param \Magento\Sales\Model\Order $order
     * @return array
     */
    public function format(\Magento\Sales\Model\Order $order): array
    {
        $productsData = [];
        $items = $order->getAllVisibleItems();
        if (!empty($items)) {
            foreach ($items as $item) {
                if ($item->getPrice() == 0) {
                    continue;
                }
                $productsData[] = [
                    'name' => $item->getName(),
                    'count' => (int)$item->getQtyOrdered(),
                    'sum' => $item->getPrice() - $item->getDiscountAmount()
                ];
            }
        }
        if ($order->getShippingAmount() && ($order->getShippingAmount() > 0)) {
            $productsData[] = [
                'name' => 'Доставка',
                'count' => 1,
                'sum' => (float)$order->getShippingAmount()
            ];
        }
        return $productsData;
    }
}
