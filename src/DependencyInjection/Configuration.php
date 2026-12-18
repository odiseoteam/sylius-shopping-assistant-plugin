<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFact;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMemoryFactInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessage;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentMessageInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItem;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItemInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentSpendEntry;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentSpendEntryInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Repository\AgentConversationRepository;
use Sylius\Bundle\ResourceBundle\Controller\ResourceController;
use Sylius\Bundle\ResourceBundle\Form\Type\DefaultResourceType;
use Sylius\Resource\Factory\Factory;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Store settings. Defaults are neutral: no lexicon means no grounding, no fixture means no
 * showcase. Categories come from the catalog. Setting a list replaces the default.
 */
final class Configuration implements ConfigurationInterface
{
    public const CORE_SECTIONS = ['identity', 'models', 'prices', 'capabilities', 'budgets', 'memory', 'latency', 'fence', 'rules', 'sessions', 'conversations'];

    public const AUDIENCE = 'a customer inside the store\'s app or website while they shop';

    public const OWN_LIMITS = ['max_quantity_per_item', 'max_cart_lines', 'max_search_results'];

    /**
     * Name → [model, interface, custom repository or null, form or null]. The model of a name in
     * CORE_RESOURCES is also the core store's class.
     */
    public const RESOURCES = [
        'conversation' => [AgentConversation::class, AgentConversationInterface::class, AgentConversationRepository::class, null],
        'message' => [AgentMessage::class, AgentMessageInterface::class, null, null],
        'memory_fact' => [AgentMemoryFact::class, AgentMemoryFactInterface::class, null, null],
        'spend_entry' => [AgentSpendEntry::class, AgentSpendEntryInterface::class, null, null],
        'order_item' => [AgentOrderItem::class, AgentOrderItemInterface::class, null, null],
    ];

    /** The resources whose model is one of the core's stores. */
    public const CORE_RESOURCES = ['conversation', 'message', 'memory_fact', 'spend_entry'];

    /** @param iterable<ConfigurationExtenderInterface> $extenders packages that add their sections and resources */
    public function __construct(private readonly iterable $extenders = [])
    {
    }

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('odiseo_sylius_shopping_assistant');
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();
        $children = $root->children();

        $children->scalarNode('console_host')
            ->info('Host used to build shop URLs from the console command when the request context has none.')
            ->defaultValue('localhost');
        $children->scalarNode('search_notes')
            ->info('One line added to the prompt about how this catalog is searched (attributes, currency).')
            ->defaultValue('');
        // One note per card; an empty one is left out. Replace a note when the widget's card changes.
        $chipNotes = $children->arrayNode('presentation')->addDefaultsIfNotSet()->children()
            ->arrayNode('chip_notes')
                ->info('Added to each card\'s tool description: what the card already shows and which chips fit beside it.')
                ->addDefaultsIfNotSet()
                ->children();
        foreach (['products', 'comparison', 'plan', 'guide', 'checkout', 'order_status'] as $card) {
            $chipNotes->scalarNode($card)->defaultValue(ShoppingAssistantConfig::CHIP_NOTES[$card] ?? '');
        }
        $presets = $children->arrayNode('selling_style')
            ->info('How the assistant sells: off, educational or custom. A text under presets replaces that preset\'s paragraph (for example, to translate it); custom has none of its own.')
            ->addDefaultsIfNotSet()
            ->validate()
                ->ifTrue(static fn (array $style): bool => 'custom' === $style['preset'] && !(\is_array($style['presets']) && \is_string($style['presets']['custom'] ?? null)))
                ->thenInvalid('selling_style.preset custom needs selling_style.presets.custom.')
            ->end()
            ->validate()
                ->ifTrue(static fn (array $style): bool => \is_array($style['presets']) && [] !== array_filter($style['presets'], static fn (mixed $text): bool => \is_string($text) && mb_strlen($text) > ShoppingAssistantConfig::MAX_SELLING_STYLE_CHARS))
                ->thenInvalid(\sprintf('A selling_style preset text is longer than %d characters.', ShoppingAssistantConfig::MAX_SELLING_STYLE_CHARS))
            ->end()
            ->children()
                ->enumNode('preset')
                    ->values([...array_keys(ShoppingAssistantConfig::SELLING_STYLES), 'custom'])
                    ->defaultValue('educational')
                ->end()
                ->arrayNode('presets')->addDefaultsIfNotSet()->children();
        foreach (array_keys(ShoppingAssistantConfig::SELLING_STYLES) as $preset) {
            if ('off' !== $preset) {
                $presets->scalarNode($preset)->defaultNull();
            }
        }
        $presets->scalarNode('custom')->defaultNull();
        $children->arrayNode('shipping')->addDefaultsIfNotSet()->children()
            ->arrayNode('pickup_methods')
                ->info('Codes of the shipping methods that are a store pickup; every other method is a delivery.')
                ->scalarPrototype();

        $showcase = $children->arrayNode('showcase')->addDefaultsIfNotSet()->children();
        $showcase->scalarNode('fixture')
            ->info('JSON with product ids of this catalog for the dev showcase page; empty disables it.')
            ->defaultValue('');
        $showcase->scalarNode('template')->defaultValue('@OdiseoSyliusShoppingAssistantPlugin/shop/showcase.html.twig');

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

        // Also accepts the core's keys (max_components_per_turn, etc.) and forwards them.
        $limits = $children->arrayNode('limits')->addDefaultsIfNotSet()->ignoreExtraKeys(false)->children();
        $limits->integerNode('max_quantity_per_item')->min(1)->defaultValue(24);
        $limits->integerNode('max_cart_lines')->min(1)->defaultValue(100);
        $limits->integerNode('max_search_results')->min(1)->defaultValue(8);

        // Runtime settings, forwarded as-is to the bundle, which validates them. A store never
        // writes `odiseo_ai_conversational_agent:` itself.
        foreach (self::CORE_SECTIONS as $section) {
            $children->variableNode($section)
                ->info(\sprintf('Forwarded as is to odiseo_ai_conversational_agent.%s; see the bundle for its keys.', $section))
                ->defaultValue([])
                ->validate()
                    ->ifTrue(static fn (mixed $value): bool => 'identity' === $section && \is_array($value) && \array_key_exists('audience', $value))
                    ->thenInvalid('identity.audience is set by the plugin: the assistant talks with a customer in the store.')
                ->end();
        }
        $children->scalarNode('evals_dir')
            ->info('Eval case files for agent:eval; forwarded to odiseo_ai_conversational_agent.evals_dir.')
            ->defaultValue('%kernel.project_dir%/config/shopping_assistant/evals');
        $children->scalarNode('knowledge_dir')
            ->info('Markdown policies and guides for search_knowledge; forwarded to odiseo_ai_conversational_agent.knowledge_dir. Null leaves the files out.')
            ->defaultValue('%kernel.project_dir%/config/shopping_assistant/knowledge');
        $children->arrayNode('widget')->addDefaultsIfNotSet()->children()
            ->booleanNode('new_chat_button')
                ->info('Shows the button that starts a new conversation in the widget\'s header; false leaves it out.')
                ->defaultTrue()
            ->end()
            ->arrayNode('link_hosts')
                ->info('Hosts, besides the shop\'s, whose links in a reply are clickable (subdomains included), such as wa.me. Any other link stays text.')
                ->scalarPrototype();
        $contact = $children->arrayNode('contact')
            ->info('Where the widget sends a person when the assistant cannot answer (a reached cap, an outage).')
            ->addDefaultsIfNotSet()
            ->children();
        $contact->arrayNode('links')
            ->info('Buttons by name, such as whatsapp: { label: WhatsApp, url: \'https://wa.me/5491100000000\' }; https:, mailto: or tel:. The first one is the main button; detail is a line under its button. Empty takes the channel\'s email and phone number, as email and phone.')
            ->useAttributeAsKey('name')
            ->validate()
                ->ifTrue(static fn (array $links): bool => [] !== array_filter(array_keys($links), static fn (int|string $name): bool => 1 !== preg_match('/^[a-z0-9_]+$/', (string) $name)))
                ->thenInvalid('A contact link name takes only lowercase letters, digits and underscores.')
            ->end()
            ->arrayPrototype()
                ->children()
                    ->scalarNode('label')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('url')->isRequired()->cannotBeEmpty()
                        ->validate()
                            ->ifTrue(static fn (mixed $url): bool => !\is_string($url) || 1 !== preg_match('/^(https:\/\/|mailto:|tel:)/i', $url))
                            ->thenInvalid('A contact link must start with https://, mailto: or tel:; got %s.')
                        ->end()
                    ->end()
                    ->scalarNode('detail')->info('A line under the button, such as the address of a mailto: link.')->defaultNull()->end()
                ->end()
            ->end();
        $access = $children->arrayNode('access')
            ->info('Restricted access, for a launch: only a session that came in with ?<query_parameter>=<token> sees the assistant.')
            ->addDefaultsIfNotSet()
            ->children();
        $access->booleanNode('restricted')->info('False opens the assistant to everyone.')->defaultFalse();
        $access->scalarNode('token')->info('Secret that opens access; empty keeps the assistant closed while restricted.')->defaultValue('');
        $access->scalarNode('query_parameter')->cannotBeEmpty()->defaultValue('agent');

        $this->addResourcesSection($root);
        foreach ($this->extenders as $extender) {
            $extender->addConfiguration($root);
        }

        return $treeBuilder;
    }

    /** The agent's entities as Sylius resources. A store can swap a model for its own subclass. */
    private function addResourcesSection(ArrayNodeDefinition $node): void
    {
        $resources = $node->children()->arrayNode('resources')->addDefaultsIfNotSet()->children();
        $translations = [];
        foreach ($this->extenders as $extender) {
            $translations += $extender->translations();
        }
        foreach (self::resources($this->extenders) as $name => [$model, $interface, $repository, $form]) {
            $resource = $resources->arrayNode($name)->addDefaultsIfNotSet()->children();
            $resource->variableNode('options')->end();
            $this->addClasses($resource, $model, $interface, $repository, $form ?? DefaultResourceType::class);

            if (isset($translations[$name])) {
                [$translationModel, $translationInterface, $translationForm] = $translations[$name];
                $translation = $resource->arrayNode('translation')->addDefaultsIfNotSet()->children();
                $translation->variableNode('options')->end();
                $this->addClasses($translation, $translationModel, $translationInterface, null, $translationForm);
            }
        }
    }

    /**
     * The plugin's resources and those of its extenders.
     *
     * @param iterable<ConfigurationExtenderInterface> $extenders
     *
     * @return array<string, array{class-string, class-string, ?class-string, ?class-string}>
     */
    public static function resources(iterable $extenders): array
    {
        $resources = self::RESOURCES;
        foreach ($extenders as $extender) {
            $resources += $extender->resources();
        }

        return $resources;
    }

    private function addClasses(NodeBuilder $parent, string $model, string $interface, ?string $repository, string $form): void
    {
        $classes = $parent->arrayNode('classes')->addDefaultsIfNotSet()->children();
        $classes->scalarNode('model')->defaultValue($model)->cannotBeEmpty();
        $classes->scalarNode('interface')->defaultValue($interface)->cannotBeEmpty();
        $classes->scalarNode('controller')->defaultValue(ResourceController::class)->cannotBeEmpty();
        $repositoryNode = $classes->scalarNode('repository')->cannotBeEmpty();
        if (null !== $repository) {
            $repositoryNode->defaultValue($repository);
        }
        $classes->scalarNode('factory')->defaultValue(Factory::class);
        $classes->scalarNode('form')->defaultValue($form)->cannotBeEmpty();
    }
}
