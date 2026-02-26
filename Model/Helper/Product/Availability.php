<?php

namespace Kozar\MonobankInstallments\Model\Helper\Product;

use Magento\Catalog\Model\Product;

class Availability
{
    /**
     * @param \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
     * @param \Kozar\MonobankInstallments\Model\Method\InstallmentAdapter $installmentAdapter
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly \Kozar\MonobankInstallments\Model\Helper\Config             $configHelper,
        private readonly \Kozar\MonobankInstallments\Model\Method\InstallmentAdapter $installmentAdapter,
        private readonly \Magento\Store\Model\StoreManagerInterface                  $storeManager
    ) {
    }

    /**
     * @param Product $product
     * @return bool
     */
    public function isInstallmentsAvailable(\Magento\Catalog\Model\Product $product): bool
    {
        if (!$this->configHelper->isEnabled() || !$this->canUseForCurrency()) {
            return false;
        }

        $minPartPayments = $product->getData('monobank_installment_min');
        $maxPartPayments = $product->getData('monobank_installment_max');

        if (!$minPartPayments || !$maxPartPayments) {
            return false;
        }

        return true;
    }

    /**
     * Get maximum installments count
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return int
     */
    public function getMaxInstallments(\Magento\Catalog\Model\Product $product): int
    {
        return (int)$product->getData('monobank_installment_max');
    }

    /**
     * Get minimum installments count
     *
     * @param Product $product
     * @return int
     */
    public function getMinInstallments(\Magento\Catalog\Model\Product $product): int
    {
        return (int)$product->getData('monobank_installment_min');
    }

    /**
     * Check if installment payment can be used for current currency
     *
     * @return bool
     */
    private function canUseForCurrency(): bool
    {
        return $this->installmentAdapter->canUseForCurrency(
            $this->storeManager->getStore()->getCurrentCurrencyCode()
        );
    }
}
