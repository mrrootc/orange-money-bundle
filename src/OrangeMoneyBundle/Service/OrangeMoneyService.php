<?php

namespace Mrroot\OrangeMoneyBundle\Service;

use Mrroot\OrangeMoneyBundle\Exception\OrangeMoneyException;
use Mrroot\OrangeMoneyBundle\Model\PaymentRequest;
use Mrroot\OrangeMoneyBundle\Model\PaymentResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

/**
 * Orange Money Payment Service
 *
 * This service provides a comprehensive interface for integrating with the Orange Money API.
 * It handles OAuth2 authentication, payment initiation, transaction status checking,
 * and webhook notification processing.
 *
 * Features:
 * - OAuth2 token management with automatic renewal
 * - Payment initiation with validation
 * - Transaction status verification
 * - Webhook notification processing
 * - Comprehensive error handling and logging
 *
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class OrangeMoneyService
{
    private ?string $accessToken = null;
    private ?int $tokenExpiry = null;

    /**
     * Constructor for Orange Money Service
     *
     * @param string $clientId Orange Money API client ID
     * @param string $clientSecret Orange Money API client secret
     * @param string $apiBaseUrl Base URL for Orange Money API
     * @param string $tokenEndpoint OAuth2 token endpoint
     * @param string $paymentEndpoint Payment initiation endpoint
     * @param string $transactionStatusEndpoint Transaction status check endpoint
     * @param LoggerInterface $logger Logger instance for debugging and monitoring
     * @param HttpClientInterface $httpClient HTTP client for API requests
     */
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private string $apiBaseUrl,
        private string $tokenEndpoint,
        private string $paymentEndpoint,
        private string $transactionStatusEndpoint,
        private LoggerInterface $logger,
        private HttpClientInterface $httpClient
    ) { }


    /**
     * Get OAuth2 Access Token
     *
     * Retrieves and caches an OAuth2 access token from the Orange Money API.
     * The token is automatically renewed when it expires, with a 60-second buffer
     * to prevent race conditions.
     *
     * @return string The valid access token
     * @throws OrangeMoneyException If token retrieval fails
     */
    public function getToken(): string
    {
        // Check if the token is still valid
        if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
            return $this->accessToken;
        }

        try {
            // Make OAuth2 token request using client credentials grant
            $response = $this->httpClient->request('POST', $this->getApiBaseUrl() . $this->tokenEndpoint, [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode(
                        $this->clientId . ':' . $this->clientSecret
                    ),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
                'body' => 'grant_type=client_credentials',
            ]);

            $data = $response->toArray();

            if (!isset($data['access_token'])) {
                throw new OrangeMoneyException('Access token not received', 0, $data);
            }

            $this->accessToken = $data['access_token'];
            $this->tokenExpiry = time() + ($data['expires_in'] ?? 3600) - 60; // 60s buffer

            $this->logger->info('OAuth2 token obtained successfully');
            return $this->accessToken;

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Transport error during for get token: ' . $e->getMessage());
            throw new OrangeMoneyException('Connection error to Orange Money API', 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('Error during for get token: ' . $e->getMessage());
            throw new OrangeMoneyException('Unable to obtain access token', 0, $e);
        }
    }

    /**
     * Validate Payment Data
     *
     * Validates the payment request data to ensure all required fields are present
     * and properly formatted before sending to the Orange Money API.
     *
     * @param PaymentRequest $paymentRequest The payment request to validate
     * @throws \InvalidArgumentException If validation fails
     */
    private function validatePaymentData(PaymentRequest $paymentRequest): void
    {
        if (empty($paymentRequest->getOrderId())) {
            throw new \InvalidArgumentException('Order ID is required');
        }
    }

    /**
     * Initiate Payment
     *
     * Initiates a payment transaction with the Orange Money API.
     * This method validates the payment data, obtains an access token,
     * and sends the payment request to Orange Money.
     *
     * @param PaymentRequest $paymentRequest The payment request containing all necessary data
     * @return PaymentResponse The response from Orange Money API containing payment URL and token
     * @throws OrangeMoneyException If payment initiation fails
     */
    public function initiatePayment(PaymentRequest $paymentRequest): PaymentResponse
    {
        $this->validatePaymentData($paymentRequest);

        try {
            $token = $this->getToken();

            $requestData = $paymentRequest->toArray();
            $this->logger->info('Data sent to Orange Money API', $requestData);

            $response = $this->httpClient->request('POST', $this->getApiBaseUrl() . $this->paymentEndpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ],
                'json' => $requestData
            ]);

            $data = $response->toArray();

            $this->logger->info('Payment initiated', [
                'order_id' => $paymentRequest->getOrderId(),
                'amount' => $paymentRequest->getAmount(),
                'currency' => $paymentRequest->getCurrency()
            ]);

            return new PaymentResponse($data);

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Transport error during payment initiation: ' . $e->getMessage());
            throw new OrangeMoneyException('Connection error to Orange Money API', 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('Error during payment initiation: ' . $e->getMessage());

            // Try to extract error response content for better debugging
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $errorContent = $e->getResponse()->getContent(false);
                $this->logger->error('Error response content: ' . $errorContent);
            }

            throw new OrangeMoneyException('Unable to initiate payment', 0, $e);
        }
    }

    /**
     * Check Transaction Status
     *
     * Retrieves the current status of a payment transaction.
     * According to the latest API requirements, this endpoint expects a JSON body
     * containing the pay token, order id and amount.
     *
     * @param string $payToken The payment token received from payment initiation
     * @param string $orderId The merchant order identifier
     * @param float  $amount The transaction amount
     * @return PaymentResponse The current transaction status and details
     * @throws OrangeMoneyException If status check fails
     */
    public function checkTransactionStatus(string $payToken, string $orderId, float $amount): PaymentResponse
    {
        try {
            // Get valid access token
            $token = $this->getToken();

            $response = $this->httpClient->request('POST', $this->getApiBaseUrl() . $this->transactionStatusEndpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'pay_token' => $payToken,
                    'order_id' => $orderId,
                    'amount' => $amount,
                ],
            ]);

            $data = $response->toArray();

            $this->logger->info('Transaction status verified', [
                'pay_token' => $payToken,
                'order_id' => $orderId,
                'amount' => $amount,
            ]);

            return new PaymentResponse($data);

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Transport error during status verification: ' . $e->getMessage());
            throw new OrangeMoneyException('Connection error to Orange Money API', 0, [], $e);
        } catch (\Exception $e) {
            $this->logger->error('Error during status verification: ' . $e->getMessage());
            throw new OrangeMoneyException('Unable to verify transaction status', 0, $e);
        }
    }

    /**
     * Process Webhook Notification
     *
     * Processes incoming webhook notifications from Orange Money.
     * Validates the notification data and creates a PaymentResponse
     * based on the notification content.
     *
     * @param array $notificationData The webhook notification data
     * @param string|null $expectedNotifToken Optional expected notification token for validation
     * @return JsonResponse The normalized transaction status
     * @throws OrangeMoneyException If notification processing fails
     */
    public function processNotification(array $notificationData, ?string $expectedNotifToken = null): JsonResponse
    {
        $this->validateNotification($notificationData);

        $status = $notificationData['status'];
        $notifToken = $notificationData['notif_token'];
        $txnId = $notificationData['txnid'];

        // Validate notification token if expected token is provided
        if ($expectedNotifToken !== null && $notifToken !== $expectedNotifToken) {
            throw new OrangeMoneyException(
                'Invalid notification token. Possible fraud attempt.',
                0,
                responseData: ['expected' => $expectedNotifToken, 'received' => $notifToken]
            );
        }

        $this->logger->info('Notification processed', [
            'status' => $status,
            'notif_token' => $notifToken,
            'txnid' => $txnId,
            'token_validated' => $expectedNotifToken !== null
        ]);

        return new JsonResponse([
            'status' => $status,
            'notif_token' => $notifToken,
            'token_validated' => $expectedNotifToken !== null
        ]);
    }

    /**
     * Validate Notification Data
     *
     * Validates that all required fields are present in the webhook notification.
     * This ensures data integrity and prevents processing of malformed notifications.
     *
     * @param array $data The notification data to validate
     * @throws \InvalidArgumentException If required fields are missing
     */
    private function validateNotification(array $data): void
    {
        $requiredFields = ['status', 'notif_token', 'txnid'];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Required field missing: {$field}");
            }
        }
    }

    /**
     * Get API Base URL
     *
     * Returns the configured base URL for the Orange Money API.
     *
     * @return string The API base URL
     */
    private function getApiBaseUrl(): string
    {
        return $this->apiBaseUrl;
    }
}
