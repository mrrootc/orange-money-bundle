<?php

namespace Mrroot\OrangeMoneyBundle\Model;

use Mrroot\OrangeMoneyBundle\Exception\OrangeMoneyException;

/**
 * StatusResponse class for handling Orange Money transaction status responses
 * 
 * This class encapsulates the response data from Orange Money transaction status API calls,
 * providing convenient methods to access transaction information such as status, amount,
 * currency, and other relevant transaction details.
 * 
 * @package Mrroot\OrangeMoneyBundle\Model
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class StatusResponse
{
    private string $status;
    private ?string $orderId;
    private ?float $amount;

    /**
     * StatusResponse constructor
     * 
     * @param array $data API response data containing transaction status information
     * @throws OrangeMoneyException When transaction status is missing
     */
    public function __construct(array $data)
    {
        if (!isset($data['status'])) {
            throw new OrangeMoneyException('Statut de transaction manquant.');
        }
        $this->status = $data['status'];
        $this->orderId = $data['order_id'] ?? null;
        $this->amount = $data['amount'] ?? null;
    }

    /**
     * Get the transaction status
     * 
     * Returns the current status of the transaction (e.g., 'SUCCESS', 'PENDING', 'FAILED')
     * 
     * @return string The transaction status
     */
    public function getStatus(): string { return $this->status; }

    /**
     * Get the order ID
     * 
     * Returns the unique identifier for the order associated with this transaction
     * 
     * @return string|null The order ID or null if not available
     */
    public function getOrderId(): ?string { return $this->orderId; }

    /**
     * Get the transaction amount
     * 
     * Returns the transaction amount as a float value
     * 
     * @return float|null The transaction amount or null if not available
     */
    public function getAmount(): ?float { return $this->amount; }
}
