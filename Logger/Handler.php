<?php

namespace Kozar\MonobankInstallments\Logger;

use Exception;
use Magento\Framework\Filesystem\DriverInterface;
use Monolog\LogRecord;
use Kozar\MonobankInstallments\Model\Helper\Config as ConfigHelper;

class Handler extends \Magento\Framework\Logger\Handler\Base
{
    /**
     * @var array
     */
    private const array ALLOWED_LEVELS = [
        \Monolog\Level::Notice,
        \Monolog\Level::Warning,
        \Monolog\Level::Error,
        \Monolog\Level::Critical,
        \Monolog\Level::Alert,
        \Monolog\Level::Emergency,
    ];

    /**
     * @param ConfigHelper $configHelper
     * @param DriverInterface $filesystem
     * @param string $filePath
     * @param string $fileName
     * @throws Exception
     */
    public function __construct(
        private readonly ConfigHelper $configHelper,
        DriverInterface $filesystem,
        $filePath = null,
        $fileName = null
    ) {
        parent::__construct($filesystem, $filePath, $fileName);
    }

    /**
     * @var int
     */
    protected $loggerType = \Monolog\Level::Debug;

    /**
     * @var string
     */
    protected $fileName = '/var/log/monobank_installments.log';

    /**
     * @inheritDoc
     */
    protected function write(LogRecord $record): void
    {

        $level = $record->level ?? \Monolog\Level::Debug;
        if (!$this->configHelper->isLogEnabled() && !in_array($level, self::ALLOWED_LEVELS)) {
            return;
        }

        parent::write($record);
    }
}
