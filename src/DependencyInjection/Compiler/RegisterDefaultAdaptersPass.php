<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\Policy\MarkdownPolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PostalCodeHint;
use Odiseo\SyliusShoppingAssistantPlugin\Port\TrackingUrlResolver;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\CartPostalCodeHint;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\DoctrineCatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\ShipmentTrackingUrlResolver;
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
        $this->bind($container, CatalogReader::class, null, DoctrineCatalogReader::class, false);
        $this->bind($container, PolicyReader::class, null, MarkdownPolicyReader::class, false);
        $this->bind($container, PostalCodeHint::class, null, CartPostalCodeHint::class, false);
        $this->bind($container, TrackingUrlResolver::class, null, ShipmentTrackingUrlResolver::class, false);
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
