<?php

namespace Kozar\MonobankInstallments\Model\Webhook;

use Magento\Framework\Exception\NotFoundException;
use Kozar\MonobankInstallments\Api\StatusHandlerInterface;

class StatusCommandPool
{
    /**
     * @param array $commands
     */
    public function __construct(
        private readonly array $commands = []
    ) {
    }

    /**
     * Retrieves status handler based on webhook status code
     *
     * @param string $statusCode
     * @return StatusHandlerInterface
     * @throws NotFoundException
     */
    public function get(string $statusCode): StatusHandlerInterface
    {
        if (!isset($this->commands[$statusCode]) ||
            !($this->commands[$statusCode] instanceof StatusHandlerInterface)
        ) {
            throw new NotFoundException(
                __('The "%1" status handler doesn\'t exist. Verify the webhook status and try again.', $statusCode)
            );
        }

        return $this->commands[$statusCode];
    }
}
