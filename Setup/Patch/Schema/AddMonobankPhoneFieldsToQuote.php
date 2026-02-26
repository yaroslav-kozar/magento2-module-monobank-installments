<?php
declare(strict_types=1);

namespace Kozar\MonobankInstallments\Setup\Patch\Schema;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Quote\Setup\QuoteSetupFactory;
use Kozar\MonobankInstallments\Setup\SchemaInformation;

class AddMonobankPhoneFieldsToQuote implements
    \Magento\Framework\Setup\Patch\SchemaPatchInterface,
    \Magento\Framework\Setup\Patch\PatchRevertableInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param QuoteSetupFactory $quoteSetupFactory
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly QuoteSetupFactory $quoteSetupFactory
    ) {
    }

    /**
     * Add new attributes for quote entity
     *
     * @return void
     */
    public function apply(): void
    {
        $this->moduleDataSetup->startSetup();

        $quoteSetup = $this->quoteSetupFactory->create(['setup' => $this->moduleDataSetup]);

        $quoteSetup->addAttribute(
            'quote',
            SchemaInformation::MONOBANK_PHONE_VALIDATED,
            SchemaInformation::PHONE_VALIDATED_ATTR
        );

        $quoteSetup->addAttribute(
            'quote',
            SchemaInformation::MONOBANK_VALIDATED_PHONE,
            SchemaInformation::VALIDATED_PHONE_ATTR
        );

        $this->moduleDataSetup->endSetup();
    }

    /**
     * Add ability to revert DB changes in case of uninstall extension
     *
     * @return void
     */
    public function revert(): void
    {
        $this->moduleDataSetup->startSetup();

        $quoteSetup = $this->quoteSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $quoteSetup->removeAttribute('quote', SchemaInformation::MONOBANK_PHONE_VALIDATED);
        $quoteSetup->removeAttribute('quote', SchemaInformation::MONOBANK_VALIDATED_PHONE);

        $this->moduleDataSetup->endSetup();
    }

    /**
     * @return array|string[]
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return array|string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }
}
