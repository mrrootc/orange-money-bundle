# Orange Money Controller Example

This example shows how to implement a complete controller to handle Orange Money payments with the bundle.

## Complete Controller

```php
<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;
use OrangeMoneyBundle\Service\OrangeMoneyService;
use OrangeMoneyBundle\Model\PaymentRequest;

class PaymentController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Initiate Orange Money payment
     *
     * @param Request $request HTTP request containing payment data
     * @param OrangeMoneyService $orangeMoneyService Orange Money service
     * @return JsonResponse JSON response with payment URL or error
     */
    #[Route('/example/payment', name: 'example_payment', methods: ['POST', 'GET'])]
    public function initiatePayment(
        Request $request,
        OrangeMoneyService $orangeMoneyService,
    ): JsonResponse {
        try {
            // Validation and data retrieval
            $validationResult = $this->validatePaymentData($request);
            if ($validationResult !== null) {
                return $validationResult;
            }

            // Get parameters from query string or body
            $amount = $request->query->get('amount') ?? $request->request->get('amount') ?? 100000;
            $currency = $request->query->get('currency') ?? $request->request->get('currency') ?? "OUV";
            $reference = $request->query->get('reference') ?? $request->request->get('reference') ?? "ORDER-" . uniqid();

            // Configure callback URLs
            $callbackUrls = $this->getCallbackUrls($request);

            // Create payment request
            $paymentRequest = new PaymentRequest(
                $this->generateOrderId(),
                $amount,
                $currency,
                $reference,
                $this->getParameter('OM_MERCHANT_KEY'),
                $callbackUrls['return'],
                $callbackUrls['cancel'],
                $callbackUrls['notification']
            );

            // Log payment attempt
            $this->logger->info('Orange Money payment initiation', [
                'order_id' => $paymentRequest->getOrderId(),
                'amount' => $amount,
                'currency' => $currency
            ]);

            $paymentResponse = $orangeMoneyService->initiatePayment($paymentRequest);

            // Log success
            $this->logger->info('Orange Money payment initiated successfully', [
                'pay_token' => $paymentResponse->getPayToken()
            ]);

            // IMPORTANT: Store these values for webhook validation
            // You should save these in your database or session:
            // - $paymentResponse->getPayToken() (payToken)
            // - $paymentRequest->getOrderId() (orderId) 
            // - $paymentResponse->getNotifToken() (notifToken)
            // These will be needed in the webhook handler for validation

            // Redirect to Orange Money payment page
            return new JsonResponse([
                'success' => true,
                'payment_url' => $paymentResponse->getPaymentUrl(),
                'pay_token' => $paymentResponse->getPayToken(),
                'order_id' => $paymentRequest->getOrderId(),
                'notifToken' => $paymentResponse->getNotifToken(),
                'amount' => $amount,
                'paymentResponse' => $paymentResponse
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Error during Orange Money payment initiation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return new JsonResponse([
                'success' => false,
                'error' => 'An error occurred during payment initiation',
                'details' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Handle Orange Money webhook notifications
     *
     * @param Request $request Notification request
     * @param OrangeMoneyService $orangeMoneyService Orange Money service
     * @return JsonResponse Processing response
     */
    #[Route('/example/payment/notification', name: 'example_payment_notification', methods: ['POST'])]
    public function paymentNotification(Request $request, OrangeMoneyService $orangeMoneyService): JsonResponse
    {
        try {
            // Retrieve stored values from your database/session based on the webhook data
            // These values should have been saved during payment initiation:
            $payToken = "v1c3aysnvznted9e96rspaddcxexrofmm1aebmfkxtgl8aesdmstxuuy1rglswci"; // Get from database
            $orderId = "OM_20250904_68b9a82d2966b"; // Get from database  
            $notifToken = "3eu94jdpfkgulio0dhayu3rochc1fmfy"; // Get from database
            $amount = 50.0; // Get from database

            // Optional: Check transaction status separately if needed
            // $checkResponse = $orangeMoneyService->checkTransactionStatus(
            //     $payToken,
            //     $orderId, 
            //     $amount
            // );
            // 
            // $this->logger->info('Status check result', [
            //     'status' => $checkResponse->getStatus()
            // ]);

            $content = $request->getContent();
            $webhookData = json_decode($content, true);

            // Automatic notif_token verification
            $response = $orangeMoneyService->processNotification($webhookData, $notifToken);
            $data = json_decode($response->getContent(), true);

            if ($data['status'] === 'SUCCESS' && $data['token_validated']) {
                // Process successful payment
                $this->logger->info('Payment completed with notif token');

                return new JsonResponse([
                    'status' => 'success',
                ], 200);
            }
            
            $this->logger->warning('Valid notification but conditions not met');

            return new JsonResponse([
                'status' => 'ignored',
                'message' => 'Notification received but conditions not met',
            ], 200);

        } catch (\Exception $e) {
            $this->logger->error('Error processing notification', [
                'error' => $e->getMessage(),
                'content' => $request->getContent()
            ]);

            return new JsonResponse([
                'status' => 'error',
                'message' => 'Error processing notification'
            ], 500);
        }
    }

    /**
     * Validate payment data
     */
    private function validatePaymentData(Request $request): ?JsonResponse
    {
        // Implement your validation logic here
        return null;
    }

    /**
     * Generate unique order ID
     */
    private function generateOrderId(): string
    {
        return 'OM_' . date('Ymd') . '_' . uniqid();
    }

    /**
     * Configure callback URLs
     */
    private function getCallbackUrls(Request $request): array
    {
        $baseUrl = $request->getSchemeAndHttpHost();
        
        return [
            'return' => $baseUrl . '/payment/success',
            'cancel' => $baseUrl . '/payment/cancel',
            'notification' => $baseUrl . '/example/payment/notification'
        ];
    }
}
```

## Important Points

### 1. Token Storage

During payment initiation, you **must** save these values:
- `payToken`: Payment token returned by Orange Money
- `orderId`: Generated order ID
- `notifToken`: Notification token for webhook validation

### 2. Webhook Validation

The webhook uses `processNotification()` which:
- Automatically validates the `notifToken`
- Verifies data integrity
- Returns validation status

### 3. Status Verification (Optional)

The `checkTransactionStatus()` method is commented in the webhook because:
- It's optional for validation
- The webhook already contains status information
- It can be used separately if needed

### 4. Error Handling

The controller includes:
- Detailed operation logging
- Exception handling
- Structured JSON responses

## Required Configuration

Make sure you have configured:

```yaml
# config/packages/orange_money.yaml
orange_money:
    merchant_key: '%env(OM_MERCHANT_KEY)%'
    api_base_url: '%env(OM_API_BASE_URL)%'
    client_id: '%env(OM_CLIENT_ID)%'
    client_secret: '%env(OM_CLIENT_SECRET)%'
```

```env
# .env
OM_MERCHANT_KEY=your_merchant_key
OM_API_BASE_URL=https://api.orange.com/orange-money-webpay/dev/v1
OM_CLIENT_ID=your_client_id
OM_CLIENT_SECRET=your_client_secret
```