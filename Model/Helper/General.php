<?php

namespace Kozar\MonobankInstallments\Model\Helper;

use Magento\Framework\UrlInterface;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class General
{
    /**
     * @param UrlInterface $urlBuilder
     * @param \Magento\Framework\App\State $state
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param Config $configHelper
     */
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly \Magento\Framework\App\State $state,
        private readonly \Magento\Checkout\Model\Session $checkoutSession,
        private readonly \Kozar\MonobankInstallments\Model\Helper\Config $configHelper
    ) {
    }

    /**
     * Get webhook URL with increment_id embedded for fast order lookup
     *
     * @param string $incrementId
     * @return string
     */
    public function getWebhookUrlForOrder(string $incrementId): string
    {
        return $this->urlBuilder->getUrl(
            'monobank_installments/webhook/status',
            ['_secure' => true, 'increment_id' => $incrementId]
        );
    }

    /**
     * @return string|null
     */
    public function getAreaCode(): ?string
    {
        try {
            return $this->state->getAreaCode();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->getAreaCode() == \Magento\Backend\App\Area\FrontNameResolver::AREA_CODE;
    }

    /**
     * @return bool
     */
    public function isMultiShipping(): bool
    {
        try {
            $quote = $this->checkoutSession->getQuote();
        } catch (\Exception $e) {
            return false;
        }

        if ($quote->getId() == null) {
            return false;
        }

        return (bool)$quote->getIsMultiShipping();
    }

    /**
     * @param \Magento\Sales\Model\Order $order
     * @return string
     */
    public function getOrderIncrementId(\Magento\Sales\Model\Order $order): string
    {
        $orderIncrementId = $order->getIncrementId();
        if ($this->configHelper->isSandboxMode()) {
            $orderIncrementId = $orderIncrementId . '-' . $this->configHelper->getSandboxOrderSuffix();
        }

        return $orderIncrementId;
    }
}
