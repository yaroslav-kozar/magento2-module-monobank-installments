<?php

namespace Kozar\MonobankInstallments\Service;

use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote;

class InstallmentCalculator
{
    private const string MONOBANK_INSTALLMENT_PARTS_KEY = 'monobank_installment_parts';

    /**
     * @param \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
     * @param \Kozar\MonobankInstallments\Model\Helper\Product\Availability $productAvailability
     */
    public function __construct(
        private readonly \Kozar\MonobankInstallments\Model\Helper\Config               $configHelper,
        private readonly \Kozar\MonobankInstallments\Model\Helper\Product\Availability $productAvailability
    ) {
    }

    /**
     * Calculate available installment parts for quote
     *
     * @param Quote $quote
     * @return array
     */
    public function calculateQuoteInstallments(Quote $quote): array
    {
        if (!$this->configHelper->isEnabled()) {
            return $this->getEmptyResult();
        }

        $items = $quote->getAllVisibleItems();
        return $this->calculateInstallmentsForItems($items);
    }

    /**
     * Calculate installments for collection of quote items
     *
     * @param iterable $items
     * @return array
     * @SuppressWarnings("php:S1142")
     */
    private function calculateInstallmentsForItems(iterable $items): array
    {
        if (empty($items)) {
            return $this->getEmptyResult();
        }

        $installmentRanges = [];
        $selectedParts = null;

        foreach ($items as $item) {
            $product = $item->getProduct();

            if (!$this->productAvailability->isInstallmentsAvailable($product)) {
                return $this->getEmptyResult();
            }

            if (!$selectedParts) {
                $selectedParts = $this->extractSelectedPartsFromItem($item);
            }

            $range = $this->getProductInstallmentRange($product);
            if ($this->isValidRange($range)) {
                $installmentRanges[] = $range;
            }
        }

        if (empty($installmentRanges)) {
            return $this->getEmptyResult();
        }

        return $this->mergeInstallmentRanges($installmentRanges, $selectedParts);
    }

    /**
     * Extract selected installment parts from item's buy request
     *
     * @param mixed $item
     * @return int|null
     */
    private function extractSelectedPartsFromItem($item): ?int
    {
        $buyRequest = $item->getBuyRequest();
        $itemSelectedParts = $buyRequest->getData(self::MONOBANK_INSTALLMENT_PARTS_KEY);

        if ($itemSelectedParts && is_numeric($itemSelectedParts)) {
            return (int)$itemSelectedParts;
        }

        return null;
    }

    /**
     * Get product installment range
     *
     * @param Product $product
     * @return array
     */
    private function getProductInstallmentRange(Product $product): array
    {
        return [
            'min' => $this->productAvailability->getMinInstallments($product),
            'max' => $this->productAvailability->getMaxInstallments($product)
        ];
    }

    /**
     * Check if range is valid (both min and max > 0)
     *
     * @param array $range
     * @return bool
     */
    private function isValidRange(array $range): bool
    {
        return $range['min'] > 0 && $range['max'] > 0;
    }

    /**
     * Merge installment ranges for multiple products
     *
     * @param array $ranges
     * @param int|null $selectedParts
     * @return array
     */
    private function mergeInstallmentRanges(array $ranges, ?int $selectedParts = null): array
    {
        if (empty($ranges)) {
            return $this->getEmptyResult();
        }

        // Handle single product with selected parts
        if (count($ranges) === 1 && $selectedParts !== null) {
            return $this->buildResultForSingleProduct($ranges[0], $selectedParts);
        }

        // Handle multiple products - find intersection
        return $this->buildResultForMultipleProducts($ranges, $selectedParts);
    }

    /**
     * Build result for single product with selected parts
     *
     * @param array $range
     * @param int $selectedParts
     * @return array
     */
    private function buildResultForSingleProduct(array $range, int $selectedParts): array
    {
        if ($selectedParts >= $range['min'] && $selectedParts <= $range['max']) {
            return [
                'min' => $range['min'],
                'max' => $range['max'],
                'available' => range($range['min'], $range['max']),
                'selected' => $selectedParts
            ];
        }

        return $this->buildStandardResult($range['min'], $range['max'], null);
    }

    /**
     * Build result for multiple products
     *
     * @param array $ranges
     * @param int|null $selectedParts
     * @return array
     */
    private function buildResultForMultipleProducts(array $ranges, ?int $selectedParts): array
    {
        $minParts = max(array_column($ranges, 'min'));
        $maxParts = min(array_column($ranges, 'max'));

        if ($minParts > $maxParts) {
            return $this->getEmptyResult();
        }

        $validatedSelection = $this->validateSelectedParts($selectedParts, $minParts, $maxParts);

        return $this->buildStandardResult($minParts, $maxParts, $validatedSelection);
    }

    /**
     * Validate selected parts against available range
     *
     * @param int|null $selectedParts
     * @param int $minParts
     * @param int $maxParts
     * @return int|null
     */
    private function validateSelectedParts(?int $selectedParts, int $minParts, int $maxParts): ?int
    {
        if ($selectedParts !== null && $selectedParts >= $minParts && $selectedParts <= $maxParts) {
            return $selectedParts;
        }

        return null;
    }

    /**
     * Build standard result structure
     *
     * @param int $min
     * @param int $max
     * @param int|null $selected
     * @return array
     */
    private function buildStandardResult(int $min, int $max, ?int $selected): array
    {
        return [
            'min' => $min,
            'max' => $max,
            'available' => range($min, $max),
            'selected' => $selected
        ];
    }

    /**
     * Get empty result
     *
     * @return array
     */
    private function getEmptyResult(): array
    {
        return [
            'min' => 0,
            'max' => 0,
            'available' => [],
            'selected' => null
        ];
    }
}
