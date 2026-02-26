<?php

namespace Kozar\MonobankInstallments\Controller\Webhook;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\Controller\ResultFactory;
use Kozar\MonobankInstallments\Api\WebhookInterface;

class Status implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @param WebhookInterface $webhook
     * @param ResultFactory $resultFactory
     */
    public function __construct(
        private readonly WebhookInterface $webhook,
        private readonly ResultFactory $resultFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $this->webhook->callback();

        return $this->resultFactory
            ->create(ResultFactory::TYPE_JSON)
            ->setData(['success' => true]);
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(
        RequestInterface $request
    ): ?InvalidRequestException {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
