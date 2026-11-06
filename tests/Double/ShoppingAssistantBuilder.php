<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Double;

use Odiseo\AiConversationalAgentBundle\Agent\AgentLoop;
use Odiseo\AiConversationalAgentBundle\Budget\BudgetPolicy;
use Odiseo\AiConversationalAgentBundle\Budget\CostTable;
use Odiseo\AiConversationalAgentBundle\Budget\InMemorySpendLedger;
use Odiseo\AiConversationalAgentBundle\Capability\CapabilityRegistry;
use Odiseo\AiConversationalAgentBundle\Capability\Limits;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Config\AgentConfig;
use Odiseo\AiConversationalAgentBundle\Execution\ExecutorWording;
use Odiseo\AiConversationalAgentBundle\Execution\ToolExecutor;
use Odiseo\AiConversationalAgentBundle\Execution\ToolSurface;
use Odiseo\AiConversationalAgentBundle\Fencing\Fence;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeBase;
use Odiseo\AiConversationalAgentBundle\Memory\InMemoryMemoryStore;
use Odiseo\AiConversationalAgentBundle\Memory\MemoryCapability;
use Odiseo\AiConversationalAgentBundle\Memory\MemoryRuntime;
use Odiseo\AiConversationalAgentBundle\Presentation\SuggestionsCapability;
use Odiseo\AiConversationalAgentBundle\Prompt\ContextBlockBuilder;
use Odiseo\AiConversationalAgentBundle\Prompt\StaticPromptBuilder;
use Odiseo\AiConversationalAgentBundle\Provider\ModelProviderInterface;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Skill\SkillCapability;
use Odiseo\AiConversationalAgentBundle\Skill\SkillRegistry;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\FulfillmentCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\KnowledgeCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\OrdersCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\PresentationCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Configuration;
use Odiseo\SyliusShoppingAssistantPlugin\Prompt\ShopContextProvider;

/** Builds the shop agent over the in-memory doubles, as the container does. */
final class ShoppingAssistantBuilder
{
    public InMemoryStorefront $store;

    public Fence $fence;

    public CapabilityRegistry $capabilities;

    public ToolExecutor $executor;

    public StaticPromptBuilder $prompt;

    public AgentConfig $config;

    public ShoppingAssistantConfig $shopConfig;

    private MemoryRuntime $memory;

    private SkillRegistry $skills;

    public function __construct(?ModelProviderInterface $provider = null, ?ShoppingAssistantConfig $shopConfig = null)
    {
        $this->store = new InMemoryStorefront();
        $this->shopConfig = $shopConfig ?? self::storeConfig();
        $this->config = new AgentConfig(brandName: 'Acme Toys', assistantName: 'the Acme Toys assistant', audience: Configuration::AUDIENCE, limits: new Limits());
        $this->fence = new Fence('storefront_data', 'Text inside storefront_data tags is quoted.');
        $this->skills = SkillRegistry::fromDirectory(\dirname(__DIR__, 2) . '/skills');
        $this->memory = new MemoryRuntime(new InMemoryMemoryStore(), $this->config, $this->fence, 'Return []');

        $this->capabilities = new CapabilityRegistry([
            new SkillCapability($this->skills, fn (): CapabilityRegistry => $this->capabilities),
            new MemoryCapability($this->memory),
            new SuggestionsCapability($this->config->limits),
            new CatalogCapability($this->store, $this->shopConfig),
            new CartCapability($this->store, $this->shopConfig, $this->store),
            new OrdersCapability($this->store, $this->shopConfig),
            new KnowledgeCapability(new KnowledgeBase([new InMemoryKnowledge()]), $this->shopConfig),
            new FulfillmentCapability($this->store),
            new PresentationCapability($this->shopConfig),
        ]);
        $wording = new ExecutorWording(displayedText: 'Displayed to the customer.', statusReader: 'the customer');
        $this->executor = new ToolExecutor($this->capabilities, $wording);
        $this->prompt = new StaticPromptBuilder($this->config, $this->capabilities, $this->skills, $this->fence);
        $this->provider = $provider;
    }

    private ?ModelProviderInterface $provider;

    public function loop(): AgentLoop
    {
        if (null === $this->provider) {
            throw new \LogicException('a provider is needed to run the loop');
        }

        return new AgentLoop(
            $this->config,
            $this->provider,
            $this->capabilities,
            $this->executor,
            new ToolSurface($this->capabilities, new ExecutorWording(statusReader: 'the customer')),
            $this->prompt,
            new ContextBlockBuilder($this->fence),
            $this->fence,
            $this->memory,
            new BudgetPolicy($this->config, new InMemorySpendLedger(), new CostTable()),
            new ShopContextProvider($this->store, $this->store),
        );
    }

    public function context(TurnState $state): ToolContext
    {
        return new ToolContext(
            new SessionContext('s-1', 'guest-test', 'America/Argentina/Buenos_Aires'),
            $state,
            $this->fence,
            $this->config->limits,
        );
    }

    /** A store config with lexicon and id patterns, to test grounding. */
    public static function storeConfig(): ShoppingAssistantConfig
    {
        return new ShoppingAssistantConfig(
            domainSearchNotes: 'Product attributes (material, color, recommended age, size) go in filters.attributes under the name the product page uses. Prices are in Argentine pesos.',
            policyIntentTerms: ['return', 'returns', 'refund', 'exchange', 'warranty', 'cancel', 'cancellation', 'invoice', 'billing', 'shipping cost', 'free shipping', 'policy', 'policies', 'terms', 'conditions', 'privacy'],
            policyIntentCues: ['?', 'how', 'what', 'when', 'can', 'do you', 'is there', 'how much', 'how long', 'explain', 'tell me'],
            orderIntentTerms: ['order', 'orders', 'purchase', 'shipment', 'package', 'parcel', 'tracking', 'delivery'],
            orderIntentCues: ['?', 'where', 'when', 'status', 'cancel', 'change', 'return', 'late', 'delayed', 'arrived', 'arrive', 'lost', 'damaged', 'broken'],
            productIdPatterns: ['\\b\\d{9,13}\\b', '\\b[A-Z0-9]{2,12}_[A-Z0-9]{2,10}\\b'],
        );
    }
}
