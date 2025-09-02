<?php

namespace Mrroot\OrangeMoneyBundle\Model;

use Mrroot\OrangeMoneyBundle\Exception\OrangeMoneyException;

/**
 * Payment Request Model
 * 
 * This class represents a payment request to be sent to the Orange Money API.
 * It encapsulates all the necessary information required to initiate a payment
 * transaction, including validation of required fields and URL formats.
 * 
 * The model ensures data integrity by validating:
 * - Order ID presence
 * - Positive amount values
 * - Valid URL formats for return, cancel, and notification URLs
 * 
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class PaymentRequest
{
    /**
     * Constructor for Payment Request
     * 
     * Creates a new payment request with validation of all required fields.
     * All URLs are validated to ensure they are properly formatted.
     * 
     * @param string $orderId Unique identifier for the order/transaction
     * @param float $amount Payment amount (must be positive)
     * @param string $currency Currency code (e.g., 'XOF', 'EUR')
     * @param string|null $reference Optional reference for the transaction
     * @param string $merchantKey Merchant identification key
     * @param string $returnUrl URL to redirect user after successful payment
     * @param string $cancelUrl URL to redirect user if payment is cancelled
     * @param string $notifUrl URL for webhook notifications from Orange Money
     * 
     * @throws OrangeMoneyException If validation fails
     */
    public function __construct(
        private string $orderId,
        private float $amount,
        private string $currency,
        private ?string $reference,
        private string $merchantKey,
        private string $returnUrl,
        private string $cancelUrl,
        private string $notifUrl
    ) {
        if (empty($orderId)) {
            throw new OrangeMoneyException('order_id requis.');
        }
        if ($amount <= 0) {
            throw new OrangeMoneyException('Montant doit être positif.');
        }
        if (!filter_var($returnUrl, FILTER_VALIDATE_URL)) {
            throw new OrangeMoneyException('return_url invalide.');
        }
        if (!filter_var($cancelUrl, FILTER_VALIDATE_URL)) {
            throw new OrangeMoneyException('cancel_url invalide.');
        }
        if (!filter_var($notifUrl, FILTER_VALIDATE_URL)) {
            throw new OrangeMoneyException('notif_url invalide.');
        }

        $this->orderId = $orderId;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->reference = $reference;
        $this->merchantKey = $merchantKey;
        $this->returnUrl = $returnUrl;
        $this->cancelUrl = $cancelUrl;
        $this->notifUrl = $notifUrl;
    }

    /**
     * Convert Payment Request to Array
     * 
     * Converts the payment request object to an associative array
     * suitable for JSON encoding and API transmission.
     * 
     * @return array The payment request data as an associative array
     */
    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'reference' => $this->reference,
            'merchant_key' => $this->merchantKey,
            'return_url' => $this->returnUrl,
            'cancel_url' => $this->cancelUrl,
            'notif_url' => $this->notifUrl,
        ];
    }

    public function getOrderId(): string { return $this->orderId; }
    public function getAmount(): float { return $this->amount; }
    public function getCurrency(): string { return $this->currency; }
}
