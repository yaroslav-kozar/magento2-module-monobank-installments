<?php

namespace Kozar\MonobankInstallments\Block\Payment;

class ConfigurableInstallmentsInfo extends \Magento\Payment\Block\ConfigurableInfo
{
    /**
     * @inheritDoc
     */
    protected function getLabel($field)
    {
        $labelMap = $this->getData('labelMapper')[$field] ?? null;
        if ($labelMap) {
            return $labelMap;
        }

        return parent::getLabel($field);
    }
}
