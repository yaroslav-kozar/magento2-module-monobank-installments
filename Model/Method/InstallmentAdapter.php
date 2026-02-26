<?php

namespace Kozar\MonobankInstallments\Model\Method;

use Magento\Catalog\Model\Product;
use Kozar\MonobankInstallments\Model\Helper\Config;
use Kozar\MonobankInstallments\Model\Helper\General;
use Kozar\MonobankInstallments\Service\QuotePhoneService;
use Magento\Framework\Event\ManagerInterface;
use Magento\Payment\Gateway\Config\ValueHandlerPoolInterface;
use Magento\Payment\Gateway\Data\PaymentDataObjectFactory;
use Magento\Payment\Gateway\Command\CommandPoolInterface;
use Magento\Payment\Gateway\Validator\ValidatorPoolInterface;
use Magento\Payment\Gateway\Command\CommandManagerInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote\Item;
use Psr\Log\LoggerInterface;

class InstallmentAdapter extends \Magento\Payment\Model\Method\Adapter
{
    /**
     * @param Config $configHelper
     * @param General $genericHelper
     * @param QuotePhoneService $quotePhoneService
     * @param ManagerInterface $eventManager
     * @param ValueHandlerPoolInterface $valueHandlerPool
     * @param PaymentDataObjectFactory $paymentDataObjectFactory
     * @param string $code
     * @param string $formBlockType
     * @param string $infoBlockType
     * @param CommandPoolInterface|null $commandPool
     * @param ValidatorPoolInterface|null $validatorPool
     * @param CommandManagerInterface|null $commandExecutor
     * @param LoggerInterface|null $logger
     * @SuppressWarnings("php:S107")
     */
    public function __construct(
        private readonly Config $configHelper,
        private readonly General $genericHelper,
        private readonly QuotePhoneService $quotePhoneService,
        ManagerInterface $eventManager,
        ValueHandlerPoolInterface $valueHandlerPool,
        PaymentDataObjectFactory $paymentDataObjectFactory,
        $code,
        $formBlockType,
        $infoBlockType,
        ?CommandPoolInterface $commandPool = null,
        ?ValidatorPoolInterface $validatorPool = null,
        ?CommandManagerInterface $commandExecutor = null,
        ?LoggerInterface $logger = null
    ) {
        parent::__construct($eventManager, $valueHandlerPool, $paymentDataObjectFactory, $code, $formBlockType, $infoBlockType, $commandPool, $validatorPool, $commandExecutor, $logger);
    }

    /**
     * @inheritDoc
     */
    public function getConfigPaymentAction(): string
    {
        return 'order';
    }

    /**
     * Check if payment method is enabled
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->configHelper->isEnabled() &&
            !$this->genericHelper->isAdmin() &&
            !$this->genericHelper->isMultiShipping() &&
            !empty($this->configHelper->getStoreId()) &&
            !empty($this->configHelper->getSecretKey());
    }

    /**
     * @inheritDoc
     * @SuppressWarnings("php:S1142")
     */
    public function isAvailable(CartInterface $quote = null): bool
    {
        if (!$this->isEnabled() || !$quote) {
            return false;
        }

        $amountInMinimalUnits = (float)$quote->getGrandTotal();
        if ($amountInMinimalUnits < $this->configHelper->getMinAmount() ||
            $amountInMinimalUnits > $this->configHelper->getMaxAmount()) {
            return false;
        }

        foreach ($quote->getAllVisibleItems() as $item) {
            /** @var Item $item */
            if (!$this->isProductSupportsInstallments($item->getProduct())) {
                return false;
            }
        }

        $result = $this->quotePhoneService->validateAndSavePhoneToQuote(
            $quote,
            $quote->getShippingAddress()->getTelephone()
        );

        if (!$result['success'] || !$result['valid']) {
            return false;
        }

        return parent::isAvailable($quote);
    }

    /**
     * Check if product supports installments
     *
     * @param Product $product
     * @return bool
     */
    public function isProductSupportsInstallments(\Magento\Catalog\Model\Product $product): bool
    {
        $installmentMax = $product->getCustomAttribute('monobank_installment_max');
        return $installmentMax && (int)$installmentMax->getValue() > 0;
    }

    /**
     * @return false
     */
    public function canVoid(): false
    {
        return false;
    }
}
