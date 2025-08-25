<?php

namespace App\OrangeMoneyBundle\Model;

use App\OrangeMoneyBundle\Exception\OrangeMoneyException;

class PaymentRequest
{
    private string $orderId;
    private float $amount;
    private string $currency;
    private ?string $reference;
    private string $merchantKey;
    private string $returnUrl;
    private string $cancelUrl;
    private string $notifUrl;
    private string $lang;

    public function __construct(
        string $orderId,
        float $amount,
        string $currency,
        ?string $reference,
        string $merchantKey,
        string $returnUrl,
        string $cancelUrl,
        string $notifUrl,
        string $lang = 'fr'
    ) {
        if (empty($orderId)) {
            throw new OrangeMoneyException('order_id requis.');
        }
        if ($amount <= 0) {
            throw new OrangeMoneyException('Montant doit être positif.');
        }
        if (!in_array($currency, ['XOF', 'XAF', 'OUV', 'GNF'])) {
            throw new OrangeMoneyException('Monnaie non supportée : ' . $currency);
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
        $this->lang = $lang;
    }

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
            'lang' => $this->lang,
        ];
    }

    public function getOrderId(): string { return $this->orderId; }
    public function getAmount(): float { return $this->amount; }
    public function getCurrency(): string { return $this->currency; }
}
