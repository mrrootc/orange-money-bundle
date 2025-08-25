<?php

namespace App\OrangeMoneyBundle\Model;

use App\OrangeMoneyBundle\Exception\OrangeMoneyException;

class StatusResponse
{
    private string $status;
    private ?string $orderId;
    private ?float $amount;

    public function __construct(array $data)
    {
        if (!isset($data['status'])) {
            throw new OrangeMoneyException('Statut de transaction manquant.');
        }
        $this->status = $data['status'];
        $this->orderId = $data['order_id'] ?? null;
        $this->amount = $data['amount'] ?? null;
    }

    public function getStatus(): string { return $this->status; }
    public function getOrderId(): ?string { return $this->orderId; }
    public function getAmount(): ?float { return $this->amount; }
}
