# 🍊 Orange Money Bundle pour Symfony

[![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://github.com/mrrootc/orange-money-bundle)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.1-777BB4.svg)](https://php.net/)
[![Symfony](https://img.shields.io/badge/symfony-5.4%7C6.x%7C7.x-000000.svg)](https://symfony.com/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Bundle Symfony pour l'intégration des paiements Orange Money. Simplifie l'intégration de l'API Orange Money dans vos applications Symfony avec une configuration flexible.

## ✨ Fonctionnalités
- ✅ Intégration complète de l'API Orange Money Web Payment
- 🔧 **Endpoints configurables** via variables d'environnement
- 🔄 **Gestion complète des callbacks** (succès, annulatio
- ✅ Logging complet des transactions
n, notification)
- 🔐 **URLs de callback configurables** et sécurisées
- 📝 **Logging complet** des transactions
- ⚡ **Configuration centralisée** via fichier `.env`
- 🛡️ **Gestion d'erreurs robuste**
- 📊 **Support des webhooks** Orange Money
- 🚀 **Compatible Symfony 5.4, 6.x et 7.x**



## 📋 Prérequis

- PHP 8.1 ou supérieur
- Symfony 6.0 ou supérieur
- Compte développeur Orange Money
- Extension PHP cURL

## 🚀 Installation

### 1. Installation via Composer

```bash
composer require mrrootc/orange-money-bundle
```

### 2. Enregistrement du bundle

Ajoutez le bundle dans `config/bundles.php` :

```php
return [
    // ... autres bundles
    App\OrangeMoneyBundle\OrangeMoneyBundle::class => ['all' => true],
];
```

### 3. Configuration des variables d'environnement

Ajoutez ces variables à votre fichier `.env` :

```env
# Identifiants Orange Money
OM_CLIENT_ID=votre_client_id
OM_CLIENT_SECRET=votre_client_secret
OM_MERCHANT_KEY=votre_merchant_key

# Configuration API
OM_API_BASE_URL=https://api.orange.com
OM_TOKEN_ENDPOINT=/oauth/v3/token
OM_PAYMENT_ENDPOINT=/orange-money-webpay/dev/v1/webpayment
OM_TRANSACTIONSTATUS_ENDPOINT=/orange-money-webpay/dev/v1/transactionstatus

# URLs de callback
OM_RETURN_URL=https://votre-site.com/payment/success
OM_CANCEL_URL=https://votre-site.com/payment/cancel
OM_NOTIF_URL=https://votre-site.com/payment/notif
```

### 4. Configuration Symfony

Ajoutez la configuration dans `config/packages/orange_money.yaml` :

```yaml
parameters:
    orange_money:
        client_id: '%env(OM_CLIENT_ID)%'
        client_secret: '%env(OM_CLIENT_SECRET)%'
        merchant_key: '%env(OM_MERCHANT_KEY)%'
        api_base_url: '%env(OM_API_BASE_URL)%'
        token_endpoint: '%env(OM_TOKEN_ENDPOINT)%'
        payment_endpoint: '%env(OM_PAYMENT_ENDPOINT)%'
        transaction_status_endpoint: '%env(OM_TRANSACTIONSTATUS_ENDPOINT)%'
        return_url: '%env(OM_RETURN_URL)%'
        cancel_url: '%env(OM_CANCEL_URL)%'
        notif_url: '%env(OM_NOTIF_URL)%'
```

## 🎯 Utilisation

### 1. Injection du service dans votre contrôleur

```php
use App\OrangeMoneyBundle\Service\OrangeMoneyService;
use App\OrangeMoneyBundle\Model\PaymentRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PaymentController extends AbstractController
{
    public function __construct(
        private OrangeMoneyService $orangeMoneyService
    ) {}

    #[Route('/payment/init', name: 'payment_init')]
    public function initPayment(): Response
    {
        $paymentRequest = new PaymentRequest(
            amount: 1000,
            currency: 'OUV',
            orderNumber: 'ORDER-' . uniqid(),
            merchantKey: $this->getParameter('orange_money.merchant_key'),
            returnUrl: $this->getParameter('orange_money.return_url'),
            cancelUrl: $this->getParameter('orange_money.cancel_url'),
            notifUrl: $this->getParameter('orange_money.notif_url')
        );

        try {
            $response = $this->orangeMoneyService->initiatePayment($paymentRequest);
            
            if ($response['success']) {
                return $this->redirect($response['payment_url']);
            }
            
            throw new \Exception('Erreur lors de l\'initialisation du paiement');
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }
}
```

### 2. Gestion des callbacks

```php
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class CallbackController extends AbstractController
{
    // Callback de succès
    public function success(Request $request): Response
    {
        $transactionId = $request->query->get('transaction_id');
        // Traiter le paiement réussi
        return $this->render('payment/success.html.twig', [
            'transaction_id' => $transactionId
        ]);
    }
    
    // Callback d'annulation
    public function cancel(Request $request): Response
    {
        // Traiter l'annulation
        return $this->render('payment/cancel.html.twig');
    }
    
    // Webhook de notification
    public function webhook(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        // Traiter la notification Orange Money
        // Vérifier la signature, mettre à jour le statut, etc.
        
        return new JsonResponse(['status' => 'success']);
    }
}
```

### 3. Test avec curl

**Initialisation via POST** :
```bash
curl -X POST http://localhost:8000/paiement/init \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 1000,
    "currency": "XOF",
    "reference": "CMD123"
  }'
```

**Initialisation via GET** :
```bash
curl "http://localhost:8000/paiement/init?amount=1000&currency=XOF&reference=CMD123"
```

**Vérification du statut** :
```bash
curl "http://localhost:8000/paiement/status/VOTRE_TOKEN_TRANSACTION"
```

**Test du webhook** :
```bash
curl -X POST http://localhost:8000/paiement/notif \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_id": "TXN123456",
    "status": "SUCCESS",
    "amount": 1000,
    "currency": "XOF"
  }'
```

## 🔄 Gestion des callbacks

### URL de retour (succès)
```
GET/POST /example/payment/return?pay_token=xxx&order_id=xxx
```

### URL d'annulation
```
GET/POST /example/payment/cancel?pay_token=xxx&order_id=xxx
```

### Webhook de notification
```
POST /example/payment/notification
Content-Type: application/json

{
  "status": "SUCCESS",
  "order_id": "ORDER_123",
  "pay_token": "xxx",
  "amount": 1000,
  "currency": "OUV"
}
```




## 🌍 Devises supportées

| Code | Devise | Pays |
|------|--------|------|
| OUV  | Ouguiya | Mauritanie |
| XOF  | Franc CFA Ouest | Sénégal, Côte d'Ivoire, Mali, etc. |
| XAF  | Franc CFA Central | Cameroun, Gabon, etc. |
| GNF  | Franc Guinéen | Guinée |

## 📊 Logging

Tous les événements sont automatiquement loggés dans `var/log/orange_money.log` :

- Tentatives de paiement
- Réponses de l'API
- Erreurs et exceptions
- Callbacks reçus

```

## 📚 Documentation API

- [Documentation officielle Orange Money](https://developer.orange.com/apis/orange-money-webpay/)
- [Guide d'intégration](DOCUMENTATION.md)
- [Exemples d'utilisation](USAGE.md)

## 🐛 Dépannage

### Erreurs courantes

**"currency XOF unknown for SX"**
- Vérifiez que la devise correspond au pays configuré
- Utilisez OUV pour la Mauritanie, XOF pour le Sénégal

**"localhost and 127.0.0.1 are not allowed"**
- Utilisez des URLs publiques pour les callbacks
- Configurez un tunnel (ngrok) pour les tests locaux

**"Invalid body field"**
- Vérifiez la configuration de votre merchant_key
- Assurez-vous que tous les champs requis sont présents



## 🔧 Fonctionnalités avancées

### Logging des transactions

Tous les événements sont automatiquement loggés :

```bash
# Voir les logs Orange Money
grep "orange_money" var/log/dev.log

# Suivre les logs en temps réel
tail -f var/log/dev.log | grep "orange_money"
```

### Gestion des erreurs

```php
use App\OrangeMoneyBundle\Exception\OrangeMoneyException;

try {
    $response = $this->orangeMoneyService->initiatePayment($paymentRequest);
} catch (OrangeMoneyException $e) {
    // Erreurs spécifiques à Orange Money
    $this->logger->error('Orange Money Error: ' . $e->getMessage());
} catch (\Exception $e) {
    // Autres erreurs
    $this->logger->error('General Error: ' . $e->getMessage());
}
```

### Validation des paramètres

```php
private function validatePaymentData(float $amount, string $currency): bool
{
    if ($amount <= 0) {
        return false;
    }
    
    $supportedCurrencies = ['XOF', 'XAF', 'GNF', 'OUV'];
    return in_array($currency, $supportedCurrencies);
}
```

## 💡 Exemples d'intégration

### Intégration dans un e-commerce

```php
class OrderController extends AbstractController
{
    public function checkout(Order $order): Response
    {
        $paymentRequest = new PaymentRequest(
            amount: $order->getTotal(),
            currency: 'XOF',
            reference: $order->getReference(),
            description: 'Commande #' . $order->getId()
        );
        
        $response = $this->orangeMoneyService->initiatePayment($paymentRequest);
        
        // Sauvegarder le token de transaction
        $order->setPaymentToken($response->getToken());
        $this->entityManager->flush();
        
        return $this->redirect($response->getPaymentUrl());
    }
}
```

### Service personnalisé

```php
use App\OrangeMoneyBundle\Service\OrangeMoneyService;

class PaymentService
{
    public function __construct(
        private OrangeMoneyService $orangeMoneyService,
        private EntityManagerInterface $entityManager
    ) {}
    
    public function processPayment(float $amount, string $reference): string
    {
        $paymentRequest = new PaymentRequest(
            amount: $amount,
            currency: 'XOF',
            reference: $reference
        );
        
        $response = $this->orangeMoneyService->initiatePayment($paymentRequest);
        
        // Logique métier personnalisée
        $this->logPaymentInitiation($response);
        
        return $response->getPaymentUrl();
    }
    
    private function logPaymentInitiation($response): void
    {
        // Votre logique de logging
    }
}
```

## 🤝 Contribution

Les contributions sont les bienvenues ! Consultez [CONTRIBUTING.md](CONTRIBUTING.md) pour plus d'informations.

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

## 🆘 Support

Pour toute question ou problème :
- Ouvrez une [issue](https://github.com/mrrootc/orange-money-bundle/issues)
- Consultez la documentation dans ce README
- Vérifiez les logs dans `var/log/dev.log`

## 📋 Checklist de déploiement

Avant de mettre en production :

- [ ] ✅ Variables d'environnement configurées
- [ ] ✅ URLs de callback accessibles publiquement
- [ ] ✅ Certificats SSL valides (HTTPS obligatoire)
- [ ] ✅ Logs configurés et monitored
- [ ] ✅ Tests de bout en bout effectués
- [ ] ✅ Gestion d'erreurs implémentée
- [ ] ✅ Validation des webhooks en place

---

**🎉 Félicitations !** Votre intégration Orange Money est maintenant complète. Le bundle est prêt à traiter les paiements Orange Money dans votre application Symfony.

**Développé avec ❤️ pour la communauté Symfony**
