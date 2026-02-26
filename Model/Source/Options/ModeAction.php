<?php

namespace Kozar\MonobankInstallments\Model\Source\Options;

class ModeAction implements \Magento\Framework\Data\OptionSourceInterface
{
    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => \Kozar\MonobankInstallments\Model\Helper\Config::ACCOUNT_MODE_SANDBOX,
                'label' => __('Sandbox'),
            ],
            [
                'value' => \Kozar\MonobankInstallments\Model\Helper\Config::ACCOUNT_MODE_PRODUCTION,
                'label' => __('Production'),
            ]
        ];
    }
}
