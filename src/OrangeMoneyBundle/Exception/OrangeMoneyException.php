<?php

namespace App\OrangeMoneyBundle\Exception;

/**
 * Exception personnalisée pour les erreurs Orange Money.
 */
class OrangeMoneyException extends \RuntimeException
{
    private ?array $responseData;
    private ?string $errorCode;

    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        ?array $responseData = null,
        ?string $errorCode = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->responseData = $responseData;
        $this->errorCode = $errorCode;
    }

    public function getResponseData(): ?array
    {
        return $this->responseData;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * Crée une exception à partir d'une réponse d'erreur de l'API Orange Money.
     */
    public static function fromApiResponse(array $response, int $httpCode = 0): self
    {
        $message = $response['message'] ?? $response['error_description'] ?? 'Erreur API Orange Money';
        $errorCode = $response['error'] ?? $response['code'] ?? null;

        return new self($message, $httpCode, null, $response, $errorCode);
    }
}