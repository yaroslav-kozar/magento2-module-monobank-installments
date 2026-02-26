<?php

namespace Kozar\MonobankInstallments\Model\Product\Attribute\Backend;

class PayPartsMax extends \Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend
{
    /**
     * @param \Magento\Framework\DataObject $object
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function validate($object)
    {
        $attributeCode = $this->getAttribute()->getAttributeCode();
        if ($object->hasData($attributeCode) && $object->getData($attributeCode)) {
            $value = $object->getData($attributeCode);
            if ($value < 3 || $value > 25) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Максимальна кількість платежів Monobank має бути від 3 до 25')
                );
            }
            $min = $object->getData('monobank_installment_min');
            if (!$min || $min < 3 || $min > 25) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Мінімальна кількість платежів Monobank має бути від 3 до 25')
                );
            }
            if ($value < $min) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Максимальна кількість платежів Monobank має бути більше мінімальної')
                );
            }
        }

        return parent::validate($object);
    }
}
