<?php

namespace Kozar\MonobankInstallments\Block\Product;

use Magento\Catalog\Model\Product;

class Installments extends \Magento\Framework\View\Element\Template
{
    /**
     * @param \Kozar\MonobankInstallments\Model\Helper\Product\Availability $productAvailability
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Pricing\Helper\Data $pricingHelper
     * @param \Magento\Framework\Serialize\Serializer\Json $serializerJson
     * @param \Magento\Framework\Locale\FormatInterface $localeFormat
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param array $data
     */
    public function __construct(
        private readonly \Kozar\MonobankInstallments\Model\Helper\Product\Availability $productAvailability,
        private readonly \Magento\Framework\Registry                                   $registry,
        private readonly \Magento\Framework\Pricing\Helper\Data                        $pricingHelper,
        private readonly \Magento\Framework\Serialize\Serializer\Json                  $serializerJson,
        private readonly \Magento\Framework\Locale\FormatInterface                     $localeFormat,
        \Magento\Framework\View\Element\Template\Context                               $context,
        array                                                                          $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get current product
     *
     * @return Product|null
     */
    public function getProduct(): ?Product
    {
        return $this->registry->registry('current_product');
    }

    /**
     * Check if installments are available for current product
     *
     * @return bool
     */
    public function isInstallmentsAvailable(): bool
    {
        $product = $this->getProduct();
        if (!$product) {
            return false;
        }

        return $this->productAvailability->isInstallmentsAvailable($product);
    }

    /**
     * Get minimum installments count
     *
     * @return int
     */
    public function getMinInstallments(): int
    {
        $product = $this->getProduct();
        if (!$product) {
            return 0;
        }

        return $this->productAvailability->getMinInstallments($product);
    }

    /**
     * Get maximum installments count
     *
     * @return int
     */
    public function getMaxInstallments(): int
    {
        $product = $this->getProduct();
        if (!$product) {
            return 0;
        }

        return $this->productAvailability->getMaxInstallments($product);
    }

    /**
     * Get available installments options
     *
     * @return array
     */
    public function getInstallmentOptions(): array
    {
        $min = $this->getMinInstallments();
        $max = $this->getMaxInstallments();
        $product = $this->getProduct();

        if (!$product || $min <= 0 || $max <= 0) {
            return [];
        }

        $options = [];
        $productPrice = $product->getFinalPrice();

        for ($i = $min; $i <= $max; $i++) {
            $monthlyPayment = $productPrice / $i;
            $options[] = [
                'parts' => $i,
                'monthly_payment' => $monthlyPayment,
                'formatted_payment' => $this->pricingHelper->currency($monthlyPayment, true, false)
            ];
        }

        return $options;
    }

    /**
     * Get minimum monthly payment for info message
     *
     * @return string
     */
    public function getMinMonthlyPayment(): string
    {
        $options = $this->getInstallmentOptions();
        if (empty($options)) {
            return '';
        }

        $minPayment = end($options)['monthly_payment'];
        return $this->pricingHelper->currency($minPayment, true, false);
    }

    /**
     * Get installments range text for info message
     *
     * @return string
     */
    public function getInstallmentsRangeText(): string
    {
        $min = $this->getMinInstallments();
        $max = $this->getMaxInstallments();

        if ($min <= 0 || $max <= 0) {
            return '';
        }

        if ($min === $max) {
            return $min . ' ' . __('payments');
        }

        return $min . ' - ' . $max . ' ' . __('payments');
    }

    /**
     * Get price format pattern
     *
     * @return string
     */
    public function getPriceFormat(): string
    {
        return $this->localeFormat->getPriceFormat()['pattern'] ?? '%s ₴';
    }

    /**
     * Get installments data as JSON
     *
     * @return string
     *
     * @throws \InvalidArgumentException
     */
    public function getInstallmentDataJson(): string
    {
        $productPrice = 0;
        $formattedPrice = '';
        if ($this->getProduct()) {
            $productPrice = $this->getProduct()->getPriceInfo()->getPrice('final_price')->getValue();
            $formattedPrice = $this->pricingHelper->currency(
                $this->getProduct()->getPriceInfo()->getPrice('final_price')->getValue(),
                true,
                false
            );
        }

        return $this->serializerJson->serialize([
            'available' => $this->isInstallmentsAvailable(),
            'options' => $this->getInstallmentOptions(),
            'product_price' => $productPrice,
            'formatted_price' => $formattedPrice,
            'min_monthly_payment' => $this->getMinMonthlyPayment(),
            'installments_range' => $this->getInstallmentsRangeText(),
            'priceFormat' => $this->getPriceFormat()
        ]);
    }

    /**
     * Get Monobank icon URL
     *
     * @return string
     */
    public function getMonobankIconUrl(): string
    {
        return $this->getViewFileUrl('Kozar_MonobankInstallments::images/monobank-icon.png');
    }
}
