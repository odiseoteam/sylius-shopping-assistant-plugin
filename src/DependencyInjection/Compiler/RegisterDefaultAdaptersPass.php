<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Order\TrackingUrlResolverInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Shipping\PostalCodeHintInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Binds each port to its Sylius adapter: the Doctrine catalog reader, the cart's postal code and
 * the shipment's tracking link. An alias set before this pass (by the store or by a package that
 * brings another adapter) always wins.
 */
final class RegisterDefaultAdaptersPass implements CompilerPassInterface
{
    private const DEFAULTS = [
        CatalogReaderInterface::class => 'odiseo_shopping_assistant.catalog.reader.doctrine',
        PostalCodeHintInterface::class => 'odiseo_shopping_assistant.shipping.postal_code_hint.cart',
        TrackingUrlResolverInterface::class => 'odiseo_shopping_assistant.order.tracking_url_resolver.shipment',
    ];

    public function process(ContainerBuilder $container): void
    {
        foreach (self::DEFAULTS as $port => $default) {
            if (!$container->hasAlias($port)) {
                $container->setAlias($port, $default);
            }
        }
    }
}
