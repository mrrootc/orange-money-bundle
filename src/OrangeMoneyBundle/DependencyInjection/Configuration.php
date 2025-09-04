<?php

namespace Mrroot\OrangeMoneyBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Orange Money Bundle Configuration
 * 
 * This class defines the configuration tree for the Orange Money bundle.
 * It specifies all the required and optional configuration parameters needed
 * to integrate with the Orange Money payment API, including authentication
 * credentials, API endpoints, and other service settings.
 * 
 * @package Mrroot\OrangeMoneyBundle\DependencyInjection
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class Configuration implements ConfigurationInterface
{
    /**
     * Get the configuration tree builder
     * 
     * Builds and returns the configuration tree for the Orange Money bundle.
     * This method defines all configuration nodes with their validation rules,
     * default values, and documentation.
     * 
     * @return TreeBuilder The configuration tree builder
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('orange_money');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('client_id')
                    ->info('Client ID for OAuth2 authentication with Orange Money API')
                    ->isRequired()
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('client_secret')
                    ->info('Client secret for OAuth2 authentication with Orange Money API')
                    ->isRequired()
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('api_base_url')
                    ->info('Base URL for the Orange Money API (e.g., https://api.orange.com)')
                    ->isRequired()
                    ->cannotBeEmpty()
                    ->defaultValue("https://api.orange.com")
                ->end()
                ->scalarNode('token_endpoint')
                    ->info('API endpoint for obtaining OAuth2 access tokens')
                    ->defaultValue('/oauth/v3/token')
                ->end()
                ->scalarNode('payment_endpoint')
                    ->info('API endpoint for initiating payment transactions')
                    ->defaultValue('/orange-money-webpay/dev/v1/webpayment')
                ->end()
                ->scalarNode('transaction_status_endpoint')
                    ->info('API endpoint for checking transaction status')
                    ->defaultValue('/orange-money-webpay/dev/v1/transactionstatus')
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
