<?php

namespace Kozar\MonobankInstallments\Model\Webhook;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\TransactionRepositoryInterface;
use Kozar\MonobankInstallments\Api\WebhookInterface;
use Kozar\MonobankInstallments\Logger\Logger;
use Kozar\MonobankInstallments\Model\Helper\Config;

class StatusCallback implements WebhookInterface
{
    /**
     * Required keys in webhook response
     */
    private const array REQUIRED_RESPONSE_KEYS = [
        'order_id',
        'state'
    ];

    /**
     * @param RequestInterface $request
     * @param OrderRepositoryInterface $orderRepository
     * @param TransactionRepositoryInterface $transactionRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param Logger $logger
     * @param Json $serializer
     * @param Config $configHelper
     * @param StatusCommandPool $statusCommandPool
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly Logger $logger,
        private readonly Json $serializer,
        private readonly Config $configHelper,
        private readonly StatusCommandPool $statusCommandPool
    ) {
    }

    /**
     * @inheritDoc
     */
    public function callback(): void
    {
        try {
            $requestBody = $this->getRequestBody();
            $this->verifySignature($requestBody);

            $decodedData = $this->getDecodedData($requestBody);
            $this->validateRequiredKeys($decodedData);

            $order = $this->getOrder($decodedData['order_id']);

            $this->statusCommandPool
                ->get($decodedData['state'])
                ->process($order, $decodedData);
        } catch (\Exception $exception) {
            $this->logger->critical('Webhook error: ' . $exception->getMessage());
        }
    }

    /**
     * Get request body from php://input
     *
     * @return string
     * @throws LocalizedException
     */
    private function getRequestBody(): string
    {
        //phpcs:ignore Magento2.Functions.DiscouragedFunction
        $requestBody = file_get_contents('php://input');

        if (!$requestBody || $requestBody === '') {
            throw new LocalizedException(__('Webhook request body is empty'));
        }

        return $requestBody;
    }

    /**
     * Verify request signature
     *
     * @param string $requestBody
     * @return void
     * @throws LocalizedException
     */
    private function verifySignature(string $requestBody): void
    {
        $receivedSignature = $this->request->getHeader('signature');

        if (empty($receivedSignature)) {
            throw new LocalizedException(__('Signature header is missing'));
        }

        $calculatedSignature = base64_encode(
            hash_hmac(
                'sha256',
                $requestBody,
                $this->configHelper->getSecretKey(),
                true
            )
        );

        if (!hash_equals($calculatedSignature, $receivedSignature)) {
            $this->logger->error('Webhook signature mismatch');
            throw new LocalizedException(__('Signature verification failed'));
        }
    }

    /**
     * Decode JSON data from request body
     *
     * @param string $requestBody
     * @return array
     * @throws \InvalidArgumentException
     */
    private function getDecodedData(string $requestBody): array
    {
        $decodedData = $this->serializer->unserialize($requestBody);

        //phpcs:ignore Magento2.Functions.DiscouragedFunction
        $this->logger->debug('Webhook Body: ' . print_r($decodedData, true));

        return $decodedData;
    }

    /**
     * Validate required keys in decoded data
     *
     * @param array $decodedData
     * @return void
     * @throws LocalizedException
     */
    private function validateRequiredKeys(array $decodedData): void
    {
        $missingKeys = [];

        foreach (self::REQUIRED_RESPONSE_KEYS as $key) {
            if (!isset($decodedData[$key])) {
                $missingKeys[] = $key;
            }
        }

        if (!empty($missingKeys)) {
            throw new LocalizedException(
                __('Invalid webhook data. Missing keys: %1', implode(', ', $missingKeys))
            );
        }
    }

    /**
     * @param string $monobankOrderId
     * @return OrderInterface
     * @throws LocalizedException
     */
    private function getOrder(string $monobankOrderId): OrderInterface
    {
        $incrementId = $this->request->getParam('increment_id');
        if ($incrementId) {
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('increment_id', $incrementId)
                ->create();
            $orders = $this->orderRepository->getList($searchCriteria);
            if ($orders->getTotalCount() > 0) {
                /** @var \Magento\Sales\Api\Data\OrderInterface */
                return $orders->getFirstItem();
            }
        }

        $txnCriteria = $this->searchCriteriaBuilder
            ->addFilter('txn_id', $monobankOrderId)
            ->create();
        $transactions = $this->transactionRepository->getList($txnCriteria);
        if ($transactions->getTotalCount() > 0) {
            return $this->orderRepository->get(
                $transactions->getFirstItem()->getOrderId()
            );
        }

        throw new LocalizedException(
            __('Order not found with Monobank order_id: %1', $monobankOrderId)
        );
    }
}
