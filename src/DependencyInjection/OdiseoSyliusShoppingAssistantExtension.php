<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\Grid\Filter\ConversationStageFilter;
use Sylius\Bundle\CoreBundle\DependencyInjection\PrependDoctrineMigrationsTrait;
use Sylius\Bundle\ResourceBundle\SyliusResourceBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class OdiseoSyliusShoppingAssistantExtension extends Extension implements PrependExtensionInterface
{
    use PrependDoctrineMigrationsTrait;

    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{console_host: string, policies_dir: string, search_notes: string, shipping: array{pickup_methods: list<string>}, showcase: array{fixture: string, template: string}, grounding: array{policy_terms: list<string>, policy_cues: list<string>, order_terms: list<string>, order_cues: list<string>, product_id_patterns: list<string>}, limits: array{max_quantity_per_item: int, max_cart_lines: int, max_search_results: int}, resources: array<string, array{classes: array{model: class-string}}>} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('odiseo_sylius_shopping_assistant.console_host', $config['console_host']);
        $container->setParameter('odiseo_sylius_shopping_assistant.policies_dir', $config['policies_dir']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_fixture', $config['showcase']['fixture']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_template', $config['showcase']['template']);
        $container->setParameter('odiseo_sylius_shopping_assistant.search_notes', $config['search_notes']);
        $container->setParameter('odiseo_sylius_shopping_assistant.shipping.pickup_methods', $config['shipping']['pickup_methods']);
        foreach ($config['grounding'] as $key => $value) {
            $container->setParameter('odiseo_sylius_shopping_assistant.grounding.' . $key, $value);
        }
        foreach ($config['limits'] as $key => $value) {
            $container->setParameter('odiseo_sylius_shopping_assistant.limits.' . $key, $value);
        }

        $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 2) . '/config'));
        $loader->load('services.yaml');
    }

    /**
     * Defaults for other bundles: the core's skills and memory prompt, framework's rate limiters,
     * a monolog channel, the widget hook and the migrations. The store's config is merged on top
     * and wins.
     */
    public function prepend(ContainerBuilder $container): void
    {
        $this->prependDoctrineMigrations($container);

        $root = \dirname(__DIR__, 2);

        // Process the plugin's own config to forward the store's settings to the core.
        /** @var array<string, mixed> $config */
        $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig('odiseo_sylius_shopping_assistant'));

        /** @var array<string, array<string, mixed>|string> $core */
        $core = [
            'skills_dir' => $root . '/skills',
            'memory' => ['extraction_prompt_file' => $root . '/src/Prompt/memory_extraction.md'],
            'identity' => ['app_events_label' => 'What happened in the store'],
        ];
        foreach (Configuration::CORE_SECTIONS as $section) {
            $own = $core[$section] ?? [];
            if (\is_array($config[$section]) && [] !== $config[$section] && \is_array($own)) {
                $core[$section] = array_replace($own, $config[$section]);
            }
        }
        /** @var array<string, mixed> $limits */
        $limits = $config['limits'];
        $coreLimits = array_diff_key($limits, array_flip(Configuration::OWN_LIMITS));
        if ([] !== $coreLimits) {
            $core['limits'] = $coreLimits;
        }
        if (null !== $config['evals_dir']) {
            $core['evals_dir'] = $config['evals_dir'];
        }
        // The core's store classes are the resource models, which the store can override.
        /** @var array<string, array{classes: array{model: string}}> $resources */
        $resources = $config['resources'];
        $core['orm'] = ['classes' => array_map(static fn (array $resource): string => $resource['classes']['model'], $resources)];
        $container->prependExtensionConfig('odiseo_ai_conversational_agent', $core);

        // Resources go through sylius_resource, which loads before the grid, so the grid sees the
        // configured class parameter.
        /** @var array<string, array{options?: mixed, classes: array<string, string>}> $resources */
        $resources = $config['resources'];
        $sylius = [];
        foreach ($resources as $name => $resource) {
            $sylius['odiseo_sylius_shopping_assistant.' . $name] = array_filter([
                'driver' => SyliusResourceBundle::DRIVER_DOCTRINE_ORM,
                'options' => $resource['options'] ?? null,
                'classes' => $resource['classes'],
            ], static fn (mixed $value): bool => null !== $value);
        }
        $container->prependExtensionConfig('sylius_resource', ['resources' => $sylius]);

        // The core brings the session and chat limiters; this one is for the shop action.
        $container->prependExtensionConfig('framework', ['rate_limiter' => [
            'agent_cart_action' => ['policy' => 'sliding_window', 'interval' => '1 hour', 'limit' => 120],
        ]]);

        // ConversationStageFilter is registered through TypeAwareFilterInterface, which carries the
        // type and the form type but not the template the grid renderer looks up per filter type.
        $container->prependExtensionConfig('sylius_grid', ['templates' => ['filter' => [
            ConversationStageFilter::TYPE => '@SyliusAdmin/shared/grid/filter/select.html.twig',
        ]]]);

        // The widget mounts in the shop's offcanvas; the store can disable it or swap the template.
        $container->prependExtensionConfig('sylius_twig_hooks', ['hooks' => [
            'sylius_shop.base.offcanvas' => ['agent_chat' => [
                'template' => '@OdiseoSyliusShoppingAssistantPlugin/widget.html.twig',
                'priority' => -100,
            ]],
        ]]);

        $container->prependExtensionConfig('monolog', [
            'channels' => ['shopping_assistant'],
            'handlers' => ['shopping_assistant' => [
                'type' => 'stream',
                'channels' => ['shopping_assistant'],
                'path' => '%kernel.logs_dir%/shopping_assistant.log',
                'level' => 'info',
            ]],
        ]);
    }

    protected function getMigrationsNamespace(): string
    {
        return 'Odiseo\SyliusShoppingAssistantPlugin\Migrations';
    }

    protected function getMigrationsDirectory(): string
    {
        return '@OdiseoSyliusShoppingAssistantPlugin/src/Migrations';
    }

    protected function getNamespacesOfMigrationsExecutedBefore(): array
    {
        return [
            'Sylius\Bundle\CoreBundle\Migrations',
        ];
    }
}
