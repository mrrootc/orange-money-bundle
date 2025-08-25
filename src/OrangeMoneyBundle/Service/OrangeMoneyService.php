<?php

namespace App\OrangeMoneyBundle\Service;

use App\OrangeMoneyBundle\Exception\OrangeMoneyException;
use App\OrangeMoneyBundle\Model\PaymentRequest;
use App\OrangeMoneyBundle\Model\PaymentResponse;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class OrangeMoneyService
{
    private string $clientId;
    private string $clientSecret;
    private string $apiBaseUrl;
    private string $tokenEndpoint;
    private string $paymentEndpoint;
    private string $transactionStatusEndpoint;
    private LoggerInterface $logger;
    private HttpClientInterface $httpClient;
    private ?string $accessToken = null;
    private ?int $tokenExpiry = null;

    public function __construct(
        string $clientId,
        string $clientSecret,
        string $apiBaseUrl,
        string $tokenEndpoint,
        string $paymentEndpoint,
        string $transactionStatusEndpoint,
        LoggerInterface $logger,
        HttpClientInterface $httpClient
    ) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->apiBaseUrl = $apiBaseUrl;
        $this->tokenEndpoint = $tokenEndpoint;
        $this->paymentEndpoint = $paymentEndpoint;
        $this->transactionStatusEndpoint = $transactionStatusEndpoint;
        $this->logger = $logger;
        $this->httpClient = $httpClient;
    }

    /**
     * Obtenir un token d'accès OAuth2
     */
    public function getToken(): string
    {
        // Vérifier si le token est encore valide
        if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
            return $this->accessToken;
        }

        try {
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
            $this->tokenExpiry = time() + ($data['expires_in'] ?? 3600) - 60; 
            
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
     * Valider les données de paiement
     */
    private function validatePaymentData(PaymentRequest $paymentRequest): void
    {
        if (empty($paymentRequest->getOrderId())) {
            throw new \InvalidArgumentException('L\'ID de commande est requis');
        }

        if ($paymentRequest->getAmount() <= 0) {
            throw new \InvalidArgumentException('Le montant doit être supérieur à 0');
        }

        $supportedCurrencies = ['OUV', 'XOF', 'GNF'];
        if (!in_array($paymentRequest->getCurrency(), $supportedCurrencies)) {
            throw new \InvalidArgumentException('Devise non supportée: ' . $paymentRequest->getCurrency());
        }
    }

    /**
     * Initier un paiement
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
            
            // Essayer de récupérer le contenu de la réponse d'erreur
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $errorContent = $e->getResponse()->getContent(false);
                $this->logger->error('Contenu de la réponse d\'erreur: ' . $errorContent);
            }
            
            throw new OrangeMoneyException('Impossible d\'initier le paiement', 0, $e);
        }
    }

    /**
     * Vérifier le statut d'une transaction
     */
    public function checkTransactionStatus(string $payToken): PaymentResponse
    {
        try {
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
     * Traiter une notification webhook
     */
    public function processNotification(array $notificationData): PaymentResponse
    {
        $this->validateNotification($notificationData);
        
        $payToken = $notificationData['pay_token'];
        
        // Vérifier le statut auprès de l'API Orange Money
        $status = $this->checkTransactionStatus($payToken);
        
        $this->logger->info('Notification traitée', [
            'pay_token' => $payToken,
            'status' => $status->getStatus()
        ]);
        
        return $status;
    }

    /**
     * Valider les données de notification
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
     * Obtenir l'URL de base de l'API
     */
    private function getApiBaseUrl(): string
    {
        return $this->apiBaseUrl;
    }


    /**
     * Méthode de compatibilité pour checkStatus
     */
    public function checkStatus(string $payToken, string $orderId, float $amount): PaymentResponse
    {
        return $this->checkTransactionStatus($payToken);
    }
}