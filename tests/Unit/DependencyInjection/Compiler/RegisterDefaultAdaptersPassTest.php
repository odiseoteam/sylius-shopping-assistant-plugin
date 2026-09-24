<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\DependencyInjection\Compiler;

use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\DoctrineCatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Compiler\RegisterDefaultAdaptersPass;
use Odiseo\SyliusShoppingAssistantPlugin\Order\ShipmentTrackingUrlResolver;
use Odiseo\SyliusShoppingAssistantPlugin\Order\TrackingUrlResolverInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\MarkdownPolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\Policy\PolicyReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Shipping\CartPostalCodeHint;
use Odiseo\SyliusShoppingAssistantPlugin\Shipping\PostalCodeHintInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class RegisterDefaultAdaptersPassTest extends TestCase
{
    private const ADAPTERS = [
        'odiseo_sylius_shopping_assistant.catalog.reader.doctrine' => DoctrineCatalogReader::class,
        'odiseo_sylius_shopping_assistant.policy.reader.markdown' => MarkdownPolicyReader::class,
        'odiseo_sylius_shopping_assistant.shipping.postal_code_hint.cart' => CartPostalCodeHint::class,
        'odiseo_sylius_shopping_assistant.order.tracking_url_resolver.shipment' => ShipmentTrackingUrlResolver::class,
    ];

    public function testEachPortGetsItsSyliusAdapter(): void
    {
        $container = $this->container([]);

        (new RegisterDefaultAdaptersPass())->process($container);

        self::assertSame('odiseo_sylius_shopping_assistant.catalog.reader.doctrine', (string) $container->getAlias(CatalogReaderInterface::class));
        self::assertSame('odiseo_sylius_shopping_assistant.policy.reader.markdown', (string) $container->getAlias(PolicyReaderInterface::class));
        self::assertSame('odiseo_sylius_shopping_assistant.shipping.postal_code_hint.cart', (string) $container->getAlias(PostalCodeHintInterface::class));
        self::assertSame('odiseo_sylius_shopping_assistant.order.tracking_url_resolver.shipment', (string) $container->getAlias(TrackingUrlResolverInterface::class));
    }

    public function testAnAliasSetByTheStoreIsKept(): void
    {
        $container = $this->container([]);
        $container->setAlias(CatalogReaderInterface::class, 'odiseo_sylius_shopping_assistant.catalog.reader.doctrine');

        (new RegisterDefaultAdaptersPass())->process($container);

        self::assertSame('odiseo_sylius_shopping_assistant.catalog.reader.doctrine', (string) $container->getAlias(CatalogReaderInterface::class));
    }

    /** @param array<string, string> $bundles */
    private function container(array $bundles): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        foreach (self::ADAPTERS as $id => $class) {
            $container->setDefinition($id, new Definition($class));
        }

        return $container;
    }
}
