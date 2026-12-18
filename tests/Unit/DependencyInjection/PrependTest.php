<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\ConfigurationExtenderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\OdiseoSyliusShoppingAssistantExtension;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class PrependTest extends TestCase
{
    public function testTheCoreGetsTheResourceModelsAsItsStores(): void
    {
        $container = $this->container();

        (new OdiseoSyliusShoppingAssistantExtension())->prepend($container);

        /** @var list<array{orm: array{classes: array<string, string>}, skills_dir: string}> $core */
        $core = $container->getExtensionConfig('odiseo_ai_conversational_agent');
        self::assertSame(AgentConversation::class, $core[0]['orm']['classes']['conversation']);
        self::assertArrayNotHasKey('order_item', $core[0]['orm']['classes'], 'Only the core\'s stores go to the core.');
        self::assertStringEndsWith('/skills', $core[0]['skills_dir']);
    }

    public function testAnExtenderAddsItsResourcesAndGetsTheConfigWithoutItsRawSections(): void
    {
        $container = $this->container();
        $container->prependExtensionConfig('odiseo_sylius_shopping_assistant', [
            'quotes' => ['enabled' => '%env(bool:QUOTES_ENABLED)%'],
        ]);
        $extender = self::quotes();
        $extension = new OdiseoSyliusShoppingAssistantExtension();
        $extension->addExtender($extender);

        $extension->prepend($container);

        self::assertNotNull($extender->prepended);
        // The %env()% is not read: the section comes with its defaults only.
        self::assertSame(['enabled' => false], $extender->prepended['quotes']);
        /** @var list<array{resources: array<string, array{classes: array{model: string}}>}> $sylius */
        $sylius = $container->getExtensionConfig('sylius_resource');
        self::assertSame(AgentConversation::class, $sylius[0]['resources']['acme_quotes.quote']['classes']['model']);
        self::assertArrayHasKey('odiseo_shopping_assistant.conversation', $sylius[0]['resources']);
    }

    /** @return ConfigurationExtenderInterface&object{prepended: array<string, mixed>|null} */
    private static function quotes(): ConfigurationExtenderInterface
    {
        return new class() implements ConfigurationExtenderInterface {
            /** @var array<string, mixed>|null */
            public ?array $prepended = null;

            public function applicationName(): string
            {
                return 'acme_quotes';
            }

            public function addConfiguration(ArrayNodeDefinition $root): void
            {
                $root->children()->arrayNode('quotes')->addDefaultsIfNotSet()->children()->booleanNode('enabled')->defaultFalse();
            }

            public function resources(): array
            {
                return ['quote' => [AgentConversation::class, AgentConversationInterface::class, null, null]];
            }

            public function translations(): array
            {
                return [];
            }

            public function rawSections(): array
            {
                return ['quotes'];
            }

            public function prepend(array $config, ContainerBuilder $container): void
            {
                $this->prepended = $config;
            }

            public function load(array $config, ContainerBuilder $container): void
            {
            }
        };
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);

        return $container;
    }
}
