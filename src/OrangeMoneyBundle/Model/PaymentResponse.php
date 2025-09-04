<?php

namespace Mrroot\OrangeMoneyBundle\Model;

/**
 * Payment Response Model
 * 
 * This class represents a response from the Orange Money API after initiating a payment
 * or checking transaction status. It encapsulates all response data and provides
 * convenient methods to access payment information and check response status.
 * 
 * The model provides:
 * - Access to payment URL and token
 * - Transaction status information
 * - Error handling and validation
 * - Convenience methods for status checking
 * 
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class PaymentResponse
{
    /**
     * Payment URL for user redirection
     */
    private ?string $paymentUrl;
    
    /**
     * Payment token for transaction tracking
     */
    private ?string $payToken;
    
    /**
     * Transaction status
     */
    private ?string $status;
    
    /**
     * Order identifier
     */
    private ?string $orderId;
    
    /**
     * Payment amount in cents/minor units
     */
    private ?int $amount;
    
    /**
     * Currency code
     */
    private ?string $currency;
    
    /**
     * Notification token for webhook validation
     */
    private ?string $notifToken;
    
    /**
     * Transaction ID from Orange Money
     */
    private ?string $txnId;
    
    /**
     * Raw response data from API
     */
    private array $rawData;

    /**
     * Constructor for Payment Response
     * 
     * Creates a payment response object from the API response data.
     * Extracts and maps relevant fields from the raw response.
     * 
     * @param array $data Raw response data from Orange Money API
     */
    public function __construct(array $data)
    {
        $this->rawData = $data;
        $this->paymentUrl = $data['payment_url'] ?? null;
        $this->payToken = $data['pay_token'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->orderId = $data['order_id'] ?? null;
        $this->amount = isset($data['amount']) ? (int) $data['amount'] : null;
        $this->currency = $data['currency'] ?? null;
        $this->notifToken = $data['notif_token'] ?? null;
        $this->txnId = $data['txnid'] ?? null;
    }

    /**
     * Get Payment URL
     * 
     * Returns the URL where the user should be redirected to complete the payment.
     * This URL is provided by Orange Money and leads to their payment interface.
     * 
     * @return string|null The payment URL or null if not available
     */
    public function getPaymentUrl(): ?string
    {
        return $this->paymentUrl;
    }

    /**
     * Get Payment Token
     * 
     * Returns the unique payment token that identifies this transaction.
     * This token is used for status checks and webhook notifications.
     * 
     * @return string|null The payment token or null if not available
     */
    public function getPayToken(): ?string
    {
        return $this->payToken;
    }

    /**
     * Get Transaction Status
     * 
     * Returns the current status of the payment transaction.
     * Common statuses include: 'PENDING', 'SUCCESS', 'FAILED', 'CANCELLED'
     * 
     * @return string|null The transaction status or null if not available
     */
    public function getStatus(): ?string
    {
        return $this->status;
    }

    /**
     * Get Order ID
     * 
     * Returns the unique order identifier associated with this payment.
     * 
     * @return string|null The order ID or null if not available
     */
    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    /**
     * Get Payment Amount
     * 
     * Returns the payment amount in the smallest currency unit (e.g., cents).
     * 
     * @return int|null The payment amount or null if not available
     */
    public function getAmount(): ?int
    {
        return $this->amount;
    }

    /**
     * Get Currency Code
     * 
     * Returns the currency code for this payment (e.g., 'XOF', 'EUR').
     * 
     * @return string|null The currency code or null if not available
     */
    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    /**
     * Get Notification Token
     * 
     * Returns the notification token used for webhook validation.
     * This token should match the one received in webhook notifications.
     * 
     * @return string|null The notification token or null if not available
     */
    public function getNotifToken(): ?string
    {
        return $this->notifToken;
    }

    /**
     * Get Transaction ID
     * 
     * Returns the Orange Money transaction ID.
     * 
     * @return string|null The transaction ID or null if not available
     */
    public function getTxnId(): ?string
    {
        return $this->txnId;
    }

    /**
     * Get Raw Response Data
     * 
     * Returns the complete raw response data from the Orange Money API.
     * Useful for accessing additional fields not explicitly mapped.
     * 
     * @return array The complete API response data
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Check if Response Contains Valid Payment URL
     * 
     * Verifies that the response contains a valid payment URL that can be used
     * to redirect the user to complete their payment.
     * 
     * @return bool True if a valid payment URL is present, false otherwise
     */
    public function hasPaymentUrl(): bool
    {
        return !empty($this->paymentUrl) && filter_var($this->paymentUrl, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Check if Response Indicates Success
     * 
     * Determines if the payment response indicates a successful operation.
     * This can be either a valid payment URL or a SUCCESS status.
     * 
     * @return bool True if the response indicates success, false otherwise
     */
    public function isSuccessful(): bool
    {
        return $this->hasPaymentUrl() || $this->status === 'SUCCESS';
    }

    /**
     * Get Error Message
     * 
     * Retrieves the error message from the API response if one exists.
     * Checks multiple possible fields where error messages might be located.
     * 
     * @return string|null The error message or null if no error
     */
    public function getErrorMessage(): ?string
    {
        return $this->rawData['message'] ?? $this->rawData['error_description'] ?? null;
    }

    /**
     * Get Error Code
     * 
     * Retrieves the error code from the API response if one exists.
     * Checks multiple possible fields where error codes might be located.
     * 
     * @return string|null The error code or null if no error
     */
    public function getErrorCode(): ?string
    {
        return $this->rawData['error'] ?? $this->rawData['code'] ?? null;
    }

    /**
     * Check if Response Contains Error
     * 
     * Determines if the API response contains any error information.
     * Returns true if either an error code or error message is present.
     * 
     * @return bool True if the response contains an error, false otherwise
     */
    public function hasError(): bool
    {
        return $this->getErrorCode() !== null || $this->getErrorMessage() !== null;
    }
}
