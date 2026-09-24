<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Order\TrackingUrlResolverInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\PolicyReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Shipping\PostalCodeHintInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Binds each port to its Sylius adapter: the Doctrine catalog reader, the cart's postal code and
 * the shipment's tracking link. An alias the store sets by hand always wins.
 */
final class RegisterDefaultAdaptersPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $this->bind($container, CatalogReaderInterface::class, null, 'odiseo_sylius_shopping_assistant.catalog.reader.doctrine', false);
        $this->bind($container, PolicyReaderInterface::class, null, 'odiseo_sylius_shopping_assistant.policy.reader.markdown', false);
        $this->bind($container, PostalCodeHintInterface::class, null, 'odiseo_sylius_shopping_assistant.shipping.postal_code_hint.cart', false);
        $this->bind($container, TrackingUrlResolverInterface::class, null, 'odiseo_sylius_shopping_assistant.order.tracking_url_resolver.shipment', false);
    }

    private function bind(ContainerBuilder $container, string $port, ?string $optional, string $default, bool $available): void
    {
        if (!$available && null !== $optional) {
            $container->removeDefinition($optional);
        }
        if (!$container->hasAlias($port)) {
            $container->setAlias($port, $available && null !== $optional ? $optional : $default);
        }
    }
}
