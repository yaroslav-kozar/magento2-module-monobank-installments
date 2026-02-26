<?php

namespace Kozar\MonobankInstallments\Gateway\Validator;

use Magento\Payment\Gateway\ConfigInterface;
use Magento\Payment\Gateway\Validator\ResultInterfaceFactory;
use Magento\Payment\Gateway\Validator\AbstractValidator;
use Magento\Store\Model\StoreManagerInterface;

class CurrencyValidator extends AbstractValidator
{
    /**
     * Inject config object and result factory
     *
     * @param ResultInterfaceFactory $resultFactory
     * @param ConfigInterface $config
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly ConfigInterface $config,
        private readonly StoreManagerInterface $storeManager,
        ResultInterfaceFactory $resultFactory,
    ) {
        parent::__construct($resultFactory);
    }

    /**
     * @inheritDoc
     */
    public function validate(array $validationSubject)
    {
        try {
            $isValid = true;
            $storeId = $validationSubject['storeId'];

            $currentCurrencyCode = $this->storeManager->getStore()->getCurrentCurrencyCode();
            if ((int)$this->config->getValue('allowspecificcurrency', $storeId) === 1) {
                $availableCurrencies = explode(
                    ',',
                    $this->config->getValue('currency', $storeId)
                );

                if (!in_array($currentCurrencyCode, $availableCurrencies)) {
                    $isValid = false;
                }
            }
        } catch (\Exception $e) {
            $isValid = false;
        }

        return $this->createResult($isValid);
    }
}
