<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Lo que cada tienda le fija al plugin. Los defaults son neutros: sin lexicón el grounding
 * no dispara, sin fixture no hay showcase; los rubros salen del catálogo, no de acá.
 * Asignar una lista reemplaza el default, no lo extiende.
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('odiseo_sylius_shopping_assistant');
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();
        $children = $root->children();

        $children->scalarNode('timezone')
            ->info('Clock of the agent: dates in the prompt and in eval runs.')
            ->defaultValue('UTC');
        $children->scalarNode('console_host')
            ->info('Host used to build shop URLs from the console command when the request context has none.')
            ->defaultValue('localhost');
        $children->scalarNode('policies_dir')
            ->info('Markdown policy pages read by the default policy reader (no CMS).')
            ->defaultValue('%kernel.project_dir%/config/shopping_assistant/policies');
        $children->scalarNode('search_notes')
            ->info('One line added to the prompt about how this catalog is searched (attributes, currency).')
            ->defaultValue('');

        $showcase = $children->arrayNode('showcase')->addDefaultsIfNotSet()->children();
        $showcase->scalarNode('fixture')
            ->info('JSON with product ids of this catalog for the dev showcase page; empty disables it.')
            ->defaultValue('');
        $showcase->scalarNode('template')->defaultValue('@OdiseoSyliusShoppingAssistantPlugin/showcase.html.twig');

        $grounding = $children->arrayNode('grounding')
            ->info('Lexicon in the customer\'s language: a message that names a term and a cue must go through the matching tool.')
            ->addDefaultsIfNotSet()
            ->children();
        foreach (['policy_terms', 'policy_cues', 'order_terms', 'order_cues'] as $list) {
            $grounding->arrayNode($list)->scalarPrototype();
        }
        $grounding->arrayNode('product_id_patterns')
            ->info('Regexes of product ids as customers type them; a message with one must go through get_product_details.')
            ->scalarPrototype();

        $limits = $children->arrayNode('limits')->addDefaultsIfNotSet()->children();
        $limits->integerNode('max_quantity_per_item')->min(1)->defaultValue(24);
        $limits->integerNode('max_cart_lines')->min(1)->defaultValue(100);
        $limits->integerNode('max_search_results')->min(1)->defaultValue(8);

        return $treeBuilder;
    }
}
