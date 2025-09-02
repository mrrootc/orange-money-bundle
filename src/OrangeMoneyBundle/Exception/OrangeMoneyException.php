<?php

namespace Mrroot\OrangeMoneyBundle\Exception;

/**
 * Custom exception class for Orange Money API errors
 * 
 * This exception class is specifically designed to handle errors that occur during
 * Orange Money API interactions. It extends the base Exception class and provides
 * additional functionality to store and retrieve API response data along with
 * error messages.
 * 
 * @package Mrroot\OrangeMoneyBundle\Exception
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class OrangeMoneyException extends \Exception
{
    private ?array $responseData;
    private ?string $errorCode;

    /**
     * OrangeMoneyException constructor
     * 
     * @param string $message The exception message
     * @param int $code The exception code
     * @param \Throwable|null $previous The previous throwable used for exception chaining
     * @param array|null $responseData Additional response data from the API
     * @param string|null $errorCode Specific error code from the API
     */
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

    /**
     * Get additional response data
     * 
     * Returns any additional data associated with the error response from the API
     * 
     * @return array|null The additional response data
     */
    public function getResponseData(): ?array
    {
        return $this->responseData;
    }

    /**
     * Get the specific error code
     * 
     * Returns the specific error code provided by the Orange Money API
     * 
     * @return string|null The error code
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * Create an exception from an Orange Money API error response
     * 
     * Factory method to create an OrangeMoneyException instance from an API error response.
     * This method extracts error information from the response and creates a properly
     * formatted exception with relevant error details.
     * 
     * @param array $response The API error response data
     * @param int $httpCode The HTTP status code from the response
     * @return self A new OrangeMoneyException instance
     */
    public static function fromApiResponse(array $response, int $httpCode = 0): self
    {
        // Extract error message from various possible response fields
        $message = $response['message'] ?? $response['error_description'] ?? 'Orange Money API Error';
        
        // Extract error code from various possible response fields
        $errorCode = $response['error'] ?? $response['code'] ?? null;

        return new self($message, $httpCode, null, $response, $errorCode);
    }
}
