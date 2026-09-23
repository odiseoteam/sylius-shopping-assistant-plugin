<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\Grid\Filter\ConversationStageFilter;
use Odiseo\SyliusShoppingAssistantPlugin\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Statistics\ConversationStatisticsProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\GuestConversationClaimer;
use Odiseo\SyliusShoppingAssistantPlugin\Sylius\SyliusOrderAttributor;
use Odiseo\SyliusShoppingAssistantPlugin\Twig\ConversationActivityRuntime;
use Sylius\Bundle\ResourceBundle\SyliusResourceBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class OdiseoSyliusShoppingAssistantExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{console_host: string, policies_dir: string, search_notes: string, showcase: array{fixture: string, template: string}, grounding: array{policy_terms: list<string>, policy_cues: list<string>, order_terms: list<string>, order_cues: list<string>, product_id_patterns: list<string>}, limits: array{max_quantity_per_item: int, max_cart_lines: int, max_search_results: int}, resources: array<string, array{classes: array{model: class-string}}>} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('odiseo_sylius_shopping_assistant.console_host', $config['console_host']);
        $container->setParameter('odiseo_sylius_shopping_assistant.policies_dir', $config['policies_dir']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_fixture', $config['showcase']['fixture']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_template', $config['showcase']['template']);

        // Pass the environment so the loader honors `when@test` in services.yaml.
        /** @var string $env */
        $env = $container->getParameter('kernel.environment');
        $loader = new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'), $env);
        $loader->load('services.yaml');

        $container->getDefinition(ShoppingAssistantConfig::class)->setArguments([
            '$domainSearchNotes' => $config['search_notes'],
            '$policyIntentTerms' => $config['grounding']['policy_terms'],
            '$policyIntentCues' => $config['grounding']['policy_cues'],
            '$orderIntentTerms' => $config['grounding']['order_terms'],
            '$orderIntentCues' => $config['grounding']['order_cues'],
            '$productIdPatterns' => $config['grounding']['product_id_patterns'],
            '$maxQuantityPerItem' => $config['limits']['max_quantity_per_item'],
            '$maxCartLines' => $config['limits']['max_cart_lines'],
            '$maxSearchResults' => $config['limits']['max_search_results'],
        ]);

        // These services query the configured entity classes, not this package's.
        $container->getDefinition(SyliusOrderAttributor::class)
            ->setArgument('$conversationClass', $config['resources']['conversation']['classes']['model']);
        $container->getDefinition(GuestConversationClaimer::class)
            ->setArgument('$conversationClass', $config['resources']['conversation']['classes']['model'])
            ->setArgument('$memoryFactClass', $config['resources']['memory_fact']['classes']['model'])
            ->setArgument('$orderClass', '%sylius.model.order.class%');
        $container->getDefinition(ConversationStatisticsProvider::class)
            ->setArgument('$conversationClass', $config['resources']['conversation']['classes']['model'])
            ->setArgument('$orderClass', '%sylius.model.order.class%')
            ->setArgument('$spendEntryClass', $config['resources']['spend_entry']['classes']['model']);
        $container->getDefinition(ConversationActivityRuntime::class)
            ->setArgument('$conversationClass', $config['resources']['conversation']['classes']['model'])
            ->setArgument('$messageClass', $config['resources']['message']['classes']['model'])
            ->setArgument('$spendEntryClass', $config['resources']['spend_entry']['classes']['model']);
    }

    /**
     * Defaults for other bundles: the core's skills and memory prompt, framework's rate limiters,
     * a monolog channel and the widget hook. The store's config is merged on top and wins.
     */
    public function prepend(ContainerBuilder $container): void
    {
        $root = \dirname(__DIR__, 2);

        // Process the plugin's own config to forward the store's settings to the core.
        /** @var array<string, mixed> $config */
        $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig('odiseo_sylius_shopping_assistant'));

        /** @var array<string, array<string, mixed>|string> $core */
        $core = [
            'skills_dir' => $root.'/skills',
            'memory' => ['extraction_prompt_file' => $root.'/src/Prompt/memory_extraction.md'],
            'identity' => ['app_events_label' => 'What happened in the store'],
        ];
        foreach (Configuration::CORE_SECTIONS as $section) {
            $own = $core[$section] ?? [];
            if (\is_array($config[$section]) && [] !== $config[$section] && \is_array($own)) {
                $core[$section] = array_replace($own, $config[$section]);
            }
        }
        /** @var array<string, mixed> $coreLimits */
        $coreLimits = array_diff_key($config['limits'], array_flip(Configuration::OWN_LIMITS));
        if ([] !== $coreLimits) {
            $core['limits'] = $coreLimits;
        }
        if (null !== $config['evals_dir']) {
            $core['evals_dir'] = $config['evals_dir'];
        }
        // The core's store classes are the resource models, which the store can override.
        $core['orm'] = ['classes' => array_map(static fn (array $resource): string => $resource['classes']['model'], $config['resources'])];
        $container->prependExtensionConfig('odiseo_ai_conversational_agent', $core);

        // Resources go through sylius_resource, which loads before the grid, so the grid sees the
        // configured class parameter.
        /** @var array<string, array{options?: mixed, classes: array<string, string>}> $resources */
        $resources = $config['resources'];
        $sylius = [];
        foreach ($resources as $name => $resource) {
            $sylius['odiseo_sylius_shopping_assistant.'.$name] = array_filter([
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
}
