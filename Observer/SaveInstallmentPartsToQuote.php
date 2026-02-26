<?php

namespace Kozar\MonobankInstallments\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Payment\Model\InfoInterface;

class SaveInstallmentPartsToQuote implements ObserverInterface
{
    /**
     * Save installment parts to payment additional information
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        /** @var \Magento\Payment\Model\Method\AbstractMethod $method */
        $method = $observer->getEvent()->getMethod();

        if ($method->getCode() !== 'monobank_installments') {
            return;
        }

        /** @var InfoInterface $info */
        $info = $observer->getEvent()->getPaymentModel();
        $data = $observer->getEvent()->getData('data');

        if (isset($data['additional_data']['monobank_installment_parts'])) {
            $installmentParts = (int)$data['additional_data']['monobank_installment_parts'];
            $info->setAdditionalInformation('monobank_installment_parts', $installmentParts);
        }
    }
}
