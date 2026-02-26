<?php

namespace Kozar\MonobankInstallments\Model\Helper;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    /**#@+
     * Constants defined xml path for store configurations
     */
    public const XML_PATH_IS_ENABLED = 'payment/monobank_installments/active';
    public const XML_PATH_API_URL = 'payment/monobank_installments/api_url';
    public const XML_PATH_STORE_ID = 'payment/monobank_installments/store_id';
    public const XML_PATH_SECRET_KEY = 'payment/monobank_installments/secret_key';
    public const XML_PATH_MIN_AMOUNT = 'payment/monobank_installments/min_amount';
    public const XML_PATH_MAX_AMOUNT = 'payment/monobank_installments/max_amount';
    public const XML_PATH_MODE = 'payment/monobank_installments/mode';
    public const XML_PATH_TEST_ORDER_SUFFIX = 'payment/monobank_installments/sandbox_mode_suffix';
    public const XML_PATH_ENABLE_LOG = 'payment/monobank_installments/enable_log';
    public const ACCOUNT_MODE_SANDBOX = 'sandbox';
    public const ACCOUNT_MODE_PRODUCTION = 'production';
    /**#@-*/

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Check if Monobank Installments is enabled
     *
     * @param int|null $websiteId
     * @return bool
     */
    public function isEnabled(?int $websiteId = null): bool
    {
        return (bool)$this->scopeConfig->isSetFlag(
            self::XML_PATH_IS_ENABLED,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    /**
     * Get API Url
     *
     * @param int|null $websiteId
     * @return string
     */
    public function getApiUrl(?int $websiteId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_API_URL,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    /**
     * Get Store ID
     *
     * @param int|null $websiteId
     * @return string
     */
    public function getStoreId(?int $websiteId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_STORE_ID,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    /**
     * Get decrypted Secret Key
     *
     * @param int|null $websiteId
     * @return string
     */
    public function getSecretKey(?int $websiteId = null): string
    {
        $encryptedKey = $this->scopeConfig->getValue(
            self::XML_PATH_SECRET_KEY,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        return $encryptedKey ? $this->encryptor->decrypt($encryptedKey) : '';
    }

    /**
     * Get minimum amount for installments
     *
     * @param int|null $websiteId
     * @return float
     */
    public function getMinAmount(?int $websiteId = null): float
    {
        return (float)$this->scopeConfig->getValue(
            self::XML_PATH_MIN_AMOUNT,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    /**
     * Get maximum amount for installments
     *
     * @param int|null $websiteId
     * @return float
     */
    public function getMaxAmount(?int $websiteId = null): float
    {
        return (float)$this->scopeConfig->getValue(
            self::XML_PATH_MAX_AMOUNT,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    /**
     * Check if the current mode is sandbox
     *
     * @return bool
     */
    public function isSandboxMode(): bool
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_MODE,
            ScopeInterface::SCOPE_WEBSITE
        ) === self::ACCOUNT_MODE_SANDBOX;
    }

    /**
     * Get sandbox order suffix
     *
     * @return string
     */
    public function getSandboxOrderSuffix(): string
    {
        $suffix = $this->scopeConfig->getValue(
            self::XML_PATH_TEST_ORDER_SUFFIX,
            ScopeInterface::SCOPE_WEBSITE
        );
        return trim((string)$suffix);
    }

    /**
     * Check if logging request information is enabled for Monobank Redirect Payment method
     *
     * @return bool
     */
    public function isLogEnabled(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_ENABLE_LOG,
            ScopeInterface::SCOPE_WEBSITE
        );
    }
}
