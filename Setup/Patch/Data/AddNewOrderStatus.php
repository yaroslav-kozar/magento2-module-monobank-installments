<?php

namespace Kozar\MonobankInstallments\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Kozar\MonobankInstallments\Model\Helper\Monobank as MonobankHelper;

class AddNewOrderStatus implements
    DataPatchInterface,
    PatchRevertableInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    /**
     * Do Upgrade
     *
     * @return AddNewOrderStatus
     */
    public function apply():self
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $this->moduleDataSetup->getConnection()->insertOnDuplicate(
            $this->moduleDataSetup->getTable('sales_order_status'),
            [
                ['status' => MonobankHelper::ORDER_STATUS_PENDING,              'label' => __('Mono Partial Payment – Pending')],
                ['status' => MonobankHelper::ORDER_STATUS_PAID,                 'label' => __('Mono Partial Payment – Paid')],
                ['status' => MonobankHelper::ORDER_STATUS_CONFIRMED,            'label' => __('Mono Partial Payment – Confirmed')],
                ['status' => MonobankHelper::ORDER_STATUS_CANCELED_BY_MANAGER,  'label' => __('Mono Partial Payment – Cancelled by Manager')],
                ['status' => MonobankHelper::ORDER_STATUS_ERROR,                'label' => __('Mono Partial Payment – Error')],
                ['status' => MonobankHelper::ORDER_STATUS_CANCEL,               'label' => __('Mono Partial Payment – Cancelled')]
            ]
        );

        $this->moduleDataSetup->getConnection()->insertOnDuplicate(
            $this->moduleDataSetup->getTable('sales_order_status_state'),
            [
                [
                    'status' => MonobankHelper::ORDER_STATUS_PENDING,
                    'state' => \Magento\Sales\Model\Order::STATE_PROCESSING,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
                [
                    'status' => MonobankHelper::ORDER_STATUS_PAID,
                    'state' => \Magento\Sales\Model\Order::STATE_PROCESSING,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
                [
                    'status' => MonobankHelper::ORDER_STATUS_CONFIRMED,
                    'state' => \Magento\Sales\Model\Order::STATE_PROCESSING,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
                [
                    'status' => MonobankHelper::ORDER_STATUS_CANCELED_BY_MANAGER,
                    'state' => \Magento\Sales\Model\Order::STATE_PROCESSING,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
                [
                    'status' => MonobankHelper::ORDER_STATUS_ERROR,
                    'state' => \Magento\Sales\Model\Order::STATE_PROCESSING,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
                [
                    'status' => MonobankHelper::ORDER_STATUS_CANCEL,
                    'state' => \Magento\Sales\Model\Order::STATE_CANCELED,
                    'is_default' => 0,
                    'visible_on_front' => 1
                ],
            ]
        );

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * Revert changes made by apply
     *
     * @return void
     */
    public function revert(): void
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $statuses = [
            MonobankHelper::ORDER_STATUS_PENDING,
            MonobankHelper::ORDER_STATUS_PAID,
            MonobankHelper::ORDER_STATUS_CONFIRMED,
            MonobankHelper::ORDER_STATUS_CANCELED_BY_MANAGER,
            MonobankHelper::ORDER_STATUS_ERROR,
            MonobankHelper::ORDER_STATUS_CANCEL
        ];

        $this->moduleDataSetup->getConnection()->delete(
            $this->moduleDataSetup->getTable('sales_order_status_state'),
            ['status IN (?)' => $statuses]
        );

        $this->moduleDataSetup->getConnection()->delete(
            $this->moduleDataSetup->getTable('sales_order_status'),
            ['status IN (?)' => $statuses]
        );

        $this->moduleDataSetup->getConnection()->endSetup();
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }
}
