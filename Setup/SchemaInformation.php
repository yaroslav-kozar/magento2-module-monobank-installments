<?php

namespace Kozar\MonobankInstallments\Setup;

use Magento\Framework\DB\Ddl\Table;

class SchemaInformation
{
    /**#@+
     * Constants defined for Quote table.
     */
    public const string MONOBANK_PHONE_VALIDATED = 'monobank_phone_validated';
    public const string MONOBANK_VALIDATED_PHONE = 'monobank_validated_phone';
    public const array PHONE_VALIDATED_ATTR = [
        'type' => Table::TYPE_SMALLINT,
        'comment' => 'Monobank Phone Validation Status'
    ];
    public const array VALIDATED_PHONE_ATTR = [
        'type' => Table::TYPE_TEXT,
        'length' => 20,
        'comment' => 'Monobank Validated Phone'
    ];
    /**#@-*/
}
