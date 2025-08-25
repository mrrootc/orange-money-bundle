<?php

namespace App\OrangeMoneyBundle\Model;

/**
 * Modèle pour les réponses de paiement Orange Money.
 */
class PaymentResponse
{
    private ?string $paymentUrl;
    private ?string $payToken;
    private ?string $status;
    private ?string $orderId;
    private ?int $amount;
    private ?string $currency;
    private array $rawData;

    public function __construct(array $data)
    {
        $this->rawData = $data;
        $this->paymentUrl = $data['payment_url'] ?? null;
        $this->payToken = $data['pay_token'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->orderId = $data['order_id'] ?? null;
        $this->amount = isset($data['amount']) ? (int) $data['amount'] : null;
        $this->currency = $data['currency'] ?? null;
    }

    public function getPaymentUrl(): ?string
    {
        return $this->paymentUrl;
    }

    public function getPayToken(): ?string
    {
        return $this->payToken;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function getAmount(): ?int
    {
        return $this->amount;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Vérifie si la réponse contient une URL de paiement valide.
     */
    public function hasPaymentUrl(): bool
    {
        return !empty($this->paymentUrl) && filter_var($this->paymentUrl, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Vérifie si la réponse indique un succès.
     */
    public function isSuccessful(): bool
    {
        return $this->hasPaymentUrl() || $this->status === 'SUCCESS';
    }

    /**
     * Obtient le message d'erreur s'il y en a un.
     */
    public function getErrorMessage(): ?string
    {
        return $this->rawData['message'] ?? $this->rawData['error_description'] ?? null;
    }

    /**
     * Obtient le code d'erreur s'il y en a un.
     */
    public function getErrorCode(): ?string
    {
        return $this->rawData['error'] ?? $this->rawData['code'] ?? null;
    }

    /**
     * Vérifie si la réponse contient une erreur.
     */
    public function hasError(): bool
    {
        return $this->getErrorCode() !== null || $this->getErrorMessage() !== null;
    }
}