<?php

namespace Mrroot\OrangeMoneyBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Orange Money Bundle
 * 
 * This is the main bundle class for the Orange Money payment integration.
 * It provides a complete solution for integrating Orange Money payment services
 * into Symfony applications, including:
 * 
 * - Payment initiation and processing
 * - Transaction status checking
 * - Webhook handling for payment notifications
 * - Secure API communication with Orange Money services
 * - Configuration management for API credentials and endpoints
 * 
 * The bundle automatically registers all necessary services, configurations,
 * and routes when added to a Symfony application's bundle list.
 * 
 * Usage:
 * Add this bundle to your Symfony application's config/bundles.php:
 * ```php
 * return [
 *     // ... other bundles
 *     Mrroot\OrangeMoneyBundle\OrangeMoneyBundle::class => ['all' => true],
 * ];
 * ```
 * 
 * @package Mrroot\OrangeMoneyBundle
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class OrangeMoneyBundle extends Bundle
{
}
