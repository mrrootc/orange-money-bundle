<?php

namespace App\Controller;

use App\OrangeMoneyBundle\Model\PaymentRequest;
use App\OrangeMoneyBundle\Service\OrangeMoneyService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

/**
 * Contrôleur pour la gestion des paiements Orange Money
 * 
 * @author Orange Money Payment Bundle
 * @version 1.0.0
 */
class ExampleController extends AbstractController
{
    private const SUPPORTED_CURRENCIES = ['OUV', 'XOF', 'GNF'];
    
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    /**
      * Initie un paiement Orange Money
      * 
      * @param Request $request La requête HTTP contenant les données de paiement
      * @param OrangeMoneyService $orangeMoneyService Le service Orange Money
      * @return JsonResponse La réponse JSON avec l'URL de paiement ou l'erreur
      */
     #[Route('/example/payment', name: 'example_payment', methods: ['POST'])]
     public function initiatePayment(
         Request $request, 
         OrangeMoneyService $orangeMoneyService
     ): JsonResponse {
        try {
            // Validation et récupération des données
             $validationResult = $this->validatePaymentData($request);
             if ($validationResult !== null) {
                 return $validationResult;
             }
            
            $amount = (float) $request->request->get('amount');
            $currency = $request->request->get('currency', 'OUV');
            $reference = $request->request->get('reference');
            
            // Configuration des URLs de callback
            $callbackUrls = $this->getCallbackUrls($request);
            
            // Création de la requête de paiement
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
            
            // Log de la tentative de paiement
            $this->logger->info('Initiation de paiement Orange Money', [
                'order_id' => $paymentRequest->getOrderId(),
                'amount' => $amount,
                'currency' => $currency
            ]);
            
            $paymentResponse = $orangeMoneyService->initiatePayment($paymentRequest);
            
            // Log du succès
            $this->logger->info('Paiement Orange Money initié avec succès', [
                'pay_token' => $paymentResponse->getPayToken()
            ]);
            
            // Rediriger vers la page de paiement Orange Money
            return new JsonResponse([
                'success' => true,
                'payment_url' => $paymentResponse->getPaymentUrl(),
                'pay_token' => $paymentResponse->getPayToken(),
                'order_id' => $paymentRequest->getOrderId()
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'initiation du paiement Orange Money', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'error' => 'Une erreur est survenue lors de l\'initiation du paiement',
                'details' => $this->getParameter('kernel.environment') === 'dev' ? $e->getMessage() : null
            ], 400);
        }
    }
    
    /**
      * Valide les données de paiement
      */
     private function validatePaymentData(Request $request): ?JsonResponse
    {
        $amount = $request->request->get('amount');
        $currency = $request->request->get('currency', 'OUV');
        
        // Validation du montant
        if (!$amount || !is_numeric($amount)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Le montant est requis et doit être numérique'
            ], 400);
        }
        
        $amount = (float) $amount;
        if ($amount <= 0) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Le montant doit être supérieur à 0'
            ], 400);
        }
        
        // Validation de la devise
        if (!in_array($currency, self::SUPPORTED_CURRENCIES)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Devise non supportée. Devises acceptées: ' . implode(', ', self::SUPPORTED_CURRENCIES)
            ], 400);
        }
        
        return null;
    }
    
    /**
     * Génère un ID de commande unique
     */
    private function generateOrderId(): string
    {
        return 'OM_' . date('Ymd') . '_' . uniqid();
    }
    
    /**
      * Récupère les URLs de callback
      */
     private function getCallbackUrls(Request $request): array
     {
         // URLs par défaut depuis les variables d'environnement
         $defaultUrls = [
             'return' => $this->getParameter('OM_RETURN_URL') ?? 'https://example.com/payment/return',
             'cancel' => $this->getParameter('OM_CANCEL_URL') ?? 'https://example.com/payment/cancel',
             'notification' => $this->getParameter('OM_NOTIF_URL') ?? 'https://example.com/payment/notification'
         ];
         
         return [
             'return' => $request->request->get('return_url', $defaultUrls['return']),
             'cancel' => $request->request->get('cancel_url', $defaultUrls['cancel']),
             'notification' => $request->request->get('notif_url', $defaultUrls['notification'])
         ];
     }
    
    /**
     * Gère le retour de paiement (succès)
     */
    #[Route('/example/payment/return', name: 'example_payment_return', methods: ['GET', 'POST'])]
    public function paymentReturn(Request $request): JsonResponse
    {
        try {
            $payToken = $request->query->get('pay_token');
            $orderId = $request->query->get('order_id');
            
            $this->logger->info('Retour de paiement Orange Money', [
                'pay_token' => $payToken,
                'order_id' => $orderId,
                'all_params' => $request->query->all()
            ]);
            
            // Ici vous pouvez ajouter votre logique métier
            // Par exemple: mettre à jour le statut de la commande en base
            
            return new JsonResponse([
                'success' => true,
                'message' => 'Paiement effectué avec succès',
                'order_id' => $orderId,
                'pay_token' => $payToken
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement du retour de paiement', [
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du traitement du retour'
            ], 500);
        }
    }
    
    /**
     * Gère l'annulation de paiement
     */
    #[Route('/example/payment/cancel', name: 'example_payment_cancel', methods: ['GET', 'POST'])]
    public function paymentCancel(Request $request): JsonResponse
    {
        try {
            $payToken = $request->query->get('pay_token');
            $orderId = $request->query->get('order_id');
            
            $this->logger->info('Annulation de paiement Orange Money', [
                'pay_token' => $payToken,
                'order_id' => $orderId
            ]);
            
            // Ici vous pouvez ajouter votre logique métier
            // Par exemple: annuler la commande en base
            
            return new JsonResponse([
                'success' => true,
                'message' => 'Paiement annulé par l\'utilisateur',
                'order_id' => $orderId
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement de l\'annulation', [
                'error' => $e->getMessage()
            ]);
            
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du traitement de l\'annulation'
            ], 500);
        }
    }
    
    /**
     * Gère les notifications de paiement (webhook)
     */
    #[Route('/example/payment/notification', name: 'example_payment_notification', methods: ['POST'])]
    public function paymentNotification(Request $request): JsonResponse
    {
        try {
            $content = $request->getContent();
            $data = json_decode($content, true);
            
            $this->logger->info('Notification de paiement Orange Money reçue', [
                'data' => $data,
                'raw_content' => $content
            ]);
            
            // Validation de la signature si nécessaire
            // $this->validateNotificationSignature($request);
            
            // Traitement de la notification
            if (isset($data['status']) && $data['status'] === 'SUCCESS') {
                // Paiement confirmé
                $this->logger->info('Paiement confirmé via notification', [
                    'order_id' => $data['order_id'] ?? null
                ]);
                
                // Ici vous pouvez ajouter votre logique métier
                // Par exemple: confirmer la commande en base
            }
            
            return new JsonResponse([
                'status' => 'success',
                'message' => 'Notification traitée'
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du traitement de la notification', [
                'error' => $e->getMessage(),
                'content' => $request->getContent()
            ]);
            
            return new JsonResponse([
                'status' => 'error',
                'message' => 'Erreur lors du traitement de la notification'
            ], 500);
        }
    }
    
    /**
     * Vérifier le statut d'un paiement
     */
    #[Route('/example/payment/status/{payToken}', name: 'example_payment_status')]
    public function checkPaymentStatus(string $payToken, OrangeMoneyService $orangeMoneyService): JsonResponse
    {
        try {
            $status = $orangeMoneyService->getPaymentStatus($payToken);
            
            return new JsonResponse([
                'pay_token' => $payToken,
                'status' => $status->getStatus(),
                'amount' => $status->getAmount(),
                'currency' => $status->getCurrency()
            ]);
            
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], 400);
        }
    }
}