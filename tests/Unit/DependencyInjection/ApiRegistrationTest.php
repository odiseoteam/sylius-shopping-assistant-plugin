<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\DependencyInjection;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\OdiseoSyliusShoppingAssistantExtension;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ApiBundle\SyliusApiBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** The admin API is there only when the store runs Sylius' API. */
final class ApiRegistrationTest extends TestCase
{
    public function testWithoutTheApiNothingIsRegistered(): void
    {
        $container = $this->load([]);

        self::assertSame([], $container->getExtensionConfig('api_platform'));
        self::assertFalse($container->hasDefinition('odiseo_shopping_assistant.api.search_filter.admin.conversation'));
    }

    public function testWithTheApiTheResourcesAndFiltersAreRegistered(): void
    {
        $container = $this->load(['ApiPlatformBundle' => ApiPlatformBundle::class, 'SyliusApiBundle' => SyliusApiBundle::class]);

        /** @var list<array{mapping: array{paths: list<string>}}> $config */
        $config = $container->getExtensionConfig('api_platform');
        self::assertStringEndsWith('/config/api_platform', $config[0]['mapping']['paths'][0]);
        self::assertTrue($container->hasDefinition('odiseo_shopping_assistant.api.search_filter.admin.conversation'));
    }

    /** @param array<string, class-string> $bundles */
    private function load(array $bundles): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        $container->setParameter('kernel.project_dir', sys_get_temp_dir());
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', false);

        $extension = new OdiseoSyliusShoppingAssistantExtension();
        $extension->prepend($container);
        $extension->load([], $container);

        return $container;
    }
}
