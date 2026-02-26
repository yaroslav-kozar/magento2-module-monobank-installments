<?php

namespace Kozar\MonobankInstallments\ViewModel\ListProduct;

use Magento\Catalog\Model\Product;

class Installments implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    /**
     * @param \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
     */
    public function __construct(
        private readonly \Kozar\MonobankInstallments\Model\Helper\Product\Availability $productAvailability,
    ) {
    }

    /**
     * @param Product $product
     * @return bool
     */
    public function isInstallmentsAvailable(Product $product): bool
    {
        return $this->productAvailability->isInstallmentsAvailable($product);
    }

    /**
     * Get maximum installments count
     *
     * @param Product $product
     * @return int
     */
    public function getMaxInstallments(Product $product): int
    {
        return $this->productAvailability->getMaxInstallments($product);
    }
}
