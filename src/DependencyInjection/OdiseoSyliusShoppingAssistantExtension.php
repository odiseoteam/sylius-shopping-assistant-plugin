<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\ShoppingAssistantConfig;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class OdiseoSyliusShoppingAssistantExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{timezone: string, console_host: string, policies_dir: string, search_notes: string, showcase: array{fixture: string, template: string}, grounding: array{policy_terms: list<string>, policy_cues: list<string>, order_terms: list<string>, order_cues: list<string>, product_id_patterns: list<string>}, limits: array{max_quantity_per_item: int, max_cart_lines: int, max_search_results: int}} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('odiseo_sylius_shopping_assistant.timezone', $config['timezone']);
        $container->setParameter('odiseo_sylius_shopping_assistant.console_host', $config['console_host']);
        $container->setParameter('odiseo_sylius_shopping_assistant.policies_dir', $config['policies_dir']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_fixture', $config['showcase']['fixture']);
        $container->setParameter('odiseo_sylius_shopping_assistant.showcase_template', $config['showcase']['template']);

        // El entorno va al loader para que respete los bloques `when@test` de services.yaml.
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
    }

    /**
     * Defaults que el plugin le fija a otros bundles: al core, dónde están las skills y el prompt
     * de extracción de memoria; a framework, los limitadores que usan los controllers; a monolog,
     * el canal propio; a twig hooks, el widget. La config de la tienda se mezcla encima y gana.
     */
    public function prepend(ContainerBuilder $container): void
    {
        $root = \dirname(__DIR__, 2);

        $container->prependExtensionConfig('odiseo_ai_agent', [
            'skills_dir' => $root.'/skills',
            'memory' => ['extraction_prompt_file' => $root.'/src/Prompt/memory_extraction.md'],
        ]);

        $limiter = ['policy' => 'sliding_window', 'interval' => '1 hour'];
        $container->prependExtensionConfig('framework', ['rate_limiter' => [
            'agent_session_start' => $limiter + ['limit' => 10],
            'agent_chat_turn' => $limiter + ['limit' => 60],
            'agent_chat_turn_per_session' => $limiter + ['limit' => 40],
            'agent_cart_action' => $limiter + ['limit' => 120],
        ]]);

        // El widget se monta en el offcanvas del shop; la tienda puede apagarlo o cambiar el template.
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
