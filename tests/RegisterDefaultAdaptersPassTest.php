<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RegisterDefaultAdaptersPass;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\MarkdownPolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PostalCodeHint;
use Odiseo\SyliusShoppingAssistantPlugin\Port\TrackingUrlResolver;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\CartPostalCodeHint;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\DoctrineCatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\ShipmentTrackingUrlResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class RegisterDefaultAdaptersPassTest extends TestCase
{
    public function testEachPortGetsItsSyliusAdapter(): void
    {
        $container = $this->container([]);

        (new RegisterDefaultAdaptersPass())->process($container);

        self::assertSame(DoctrineCatalogReader::class, (string) $container->getAlias(CatalogReader::class));
        self::assertSame(MarkdownPolicyReader::class, (string) $container->getAlias(PolicyReader::class));
        self::assertSame(CartPostalCodeHint::class, (string) $container->getAlias(PostalCodeHint::class));
        self::assertSame(ShipmentTrackingUrlResolver::class, (string) $container->getAlias(TrackingUrlResolver::class));
    }

    public function testAnAliasSetByTheStoreIsKept(): void
    {
        $container = $this->container([]);
        $container->setAlias(CatalogReader::class, DoctrineCatalogReader::class);

        (new RegisterDefaultAdaptersPass())->process($container);

        self::assertSame(DoctrineCatalogReader::class, (string) $container->getAlias(CatalogReader::class));
    }

    /** @param array<string, string> $bundles */
    private function container(array $bundles): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        foreach ([DoctrineCatalogReader::class, MarkdownPolicyReader::class, CartPostalCodeHint::class, ShipmentTrackingUrlResolver::class] as $class) {
            $container->setDefinition($class, new Definition($class));
        }

        return $container;
    }
}
