<?php

namespace Mrroot\OrangeMoneyBundle\DependencyInjection;

use Exception;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * Orange Money Bundle Extension
 * 
 * This extension class is responsible for loading and processing the Orange Money bundle
 * configuration. It handles the integration of the bundle with Symfony's dependency
 * injection container, loads service definitions, and sets up configuration parameters
 * that will be used throughout the application.
 * 
 * @package Mrroot\OrangeMoneyBundle\DependencyInjection
 * @author Abdoulaye CAMARA <camaraabdoulayeroo@mail.com>
 */
class OrangeMoneyExtension extends Extension
{
    /**
     * Load the bundle configuration
     * 
     * This method processes the bundle configuration and loads service definitions.
     * It validates the configuration against the defined schema, loads the services
     * YAML file, and registers all configuration parameters in the container for
     * use by the Orange Money services.
     * 
     * @param array $configs Raw configuration from config files
     * @param ContainerBuilder $container The dependency injection container
     * @throws Exception When configuration loading fails
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yaml');

        // Register Orange Money configuration parameters in the container
        $container->setParameter('orange_money.client_id', $config['client_id']);
        $container->setParameter('orange_money.client_secret', $config['client_secret']);
        $container->setParameter('orange_money.api_base_url', $config['api_base_url']);
        $container->setParameter('orange_money.token_endpoint', $config['token_endpoint']);
        $container->setParameter('orange_money.payment_endpoint', $config['payment_endpoint']);
        $container->setParameter('orange_money.transaction_status_endpoint', $config['transaction_status_endpoint']);
    }

    /**
     * Get the extension alias
     * 
     * Returns the alias used to identify this extension in configuration files.
     * This alias is used as the root key in YAML configuration files.
     * 
     * @return string The extension alias
     */
    public function getAlias(): string
    {
        return 'orange_money';
    }
}
