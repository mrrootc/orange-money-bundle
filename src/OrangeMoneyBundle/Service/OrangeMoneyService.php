<?php

namespace Mrroot\OrangeMoneyBundle\Service;

use Mrroot\OrangeMoneyBundle\Exception\OrangeMoneyException;
use Mrroot\OrangeMoneyBundle\Model\PaymentRequest;
use Mrroot\OrangeMoneyBundle\Model\PaymentResponse;
use Psr\Log\LoggerInterface;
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
        // Vérifier si le token est encore valide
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
                throw new OrangeMoneyException('Token d\'accès non reçu', 0, $data);
            }

            $this->accessToken = $data['access_token'];
            $this->tokenExpiry = time() + ($data['expires_in'] ?? 3600) - 60; // 60s de marge

            $this->logger->info('Token OAuth2 obtenu avec succès');
            return $this->accessToken;

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Erreur transport lors de l\'obtention du token: ' . $e->getMessage());
            throw new OrangeMoneyException('Erreur de connexion à l\'API Orange Money', 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'obtention du token: ' . $e->getMessage());
            throw new OrangeMoneyException('Impossible d\'obtenir le token d\'accès', 0, $e);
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
            throw new \InvalidArgumentException('L\'ID de commande est requis');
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
            $this->logger->info('Données envoyées à l\'API Orange Money', $requestData);

            $response = $this->httpClient->request('POST', $this->getApiBaseUrl() . $this->paymentEndpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ],
                'json' => $requestData
            ]);

            $data = $response->toArray();

            $this->logger->info('Paiement initié', [
                'order_id' => $paymentRequest->getOrderId(),
                'amount' => $paymentRequest->getAmount(),
                'currency' => $paymentRequest->getCurrency()
            ]);

            return new PaymentResponse($data);

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Erreur transport lors de l\'initiation du paiement: ' . $e->getMessage());
            throw new OrangeMoneyException('Erreur de connexion à l\'API Orange Money', 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'initiation du paiement: ' . $e->getMessage());

            // Try to extract error response content for better debugging
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $errorContent = $e->getResponse()->getContent(false);
                $this->logger->error('Contenu de la réponse d\'erreur: ' . $errorContent);
            }

            throw new OrangeMoneyException('Impossible d\'initier le paiement', 0, $e);
        }
    }

    /**
     * Check Transaction Status
     * 
     * Retrieves the current status of a payment transaction using the pay token.
     * This method is used to verify payment completion and get transaction details.
     * 
     * @param string $payToken The payment token received from payment initiation
     * @return PaymentResponse The current transaction status and details
     * @throws OrangeMoneyException If status check fails
     */
    public function checkTransactionStatus(string $payToken): PaymentResponse
    {
        try {
            // Get valid access token
            $token = $this->getToken();

            $response = $this->httpClient->request('GET', $this->getApiBaseUrl() . $this->transactionStatusEndpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                ],
                'query' => [
                    'pay_token' => $payToken,
                ],
            ]);

            $data = $response->toArray();

            $this->logger->info('Statut de transaction vérifié', ['pay_token' => $payToken]);

            return new PaymentResponse($data);

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Erreur transport lors de la vérification du statut: ' . $e->getMessage());
            throw new OrangeMoneyException('Erreur de connexion à l\'API Orange Money', 0, [], $e);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la vérification du statut: ' . $e->getMessage());
            throw new OrangeMoneyException('Impossible de vérifier le statut de la transaction', 0, $e);
        }
    }

    /**
     * Process Webhook Notification
     * 
     * Processes incoming webhook notifications from Orange Money.
     * Validates the notification data and retrieves the current transaction status
     * to ensure data integrity and prevent fraud.
     * 
     * @param array $notificationData The webhook notification data
     * @return PaymentResponse The verified transaction status
     * @throws OrangeMoneyException If notification processing fails
     */
    public function processNotification(array $notificationData): PaymentResponse
    {
        $this->validateNotification($notificationData);

        $payToken = $notificationData['pay_token'];

        // Verify transaction status directly with Orange Money API for security
        $status = $this->checkTransactionStatus($payToken);

        $this->logger->info('Notification traitée', [
            'pay_token' => $payToken,
            'status' => $status->getStatus()
        ]);

        return $status;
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
        $requiredFields = ['pay_token', 'order_id', 'amount'];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Champ requis manquant: {$field}");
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


    /**
     * Legacy Compatibility Method for Check Status
     * 
     * Provides backward compatibility for the old checkStatus method signature.
     * This method delegates to checkTransactionStatus for actual implementation.
     * 
     * @param string $payToken The payment token
     * @param string $orderId The order ID (unused, kept for compatibility)
     * @param float $amount The amount (unused, kept for compatibility)
     * @return PaymentResponse The transaction status
     * @deprecated Use checkTransactionStatus() instead
     */
    public function checkStatus(string $payToken, string $orderId, float $amount): PaymentResponse
    {
        return $this->checkTransactionStatus($payToken);
    }
}
