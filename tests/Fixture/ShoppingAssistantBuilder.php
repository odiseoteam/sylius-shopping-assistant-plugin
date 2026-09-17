<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests\Fixture;

use Odiseo\AiAgentBundle\Agent\AgentLoop;
use Odiseo\AiAgentBundle\Budget\BudgetPolicy;
use Odiseo\AiAgentBundle\Budget\CostTable;
use Odiseo\AiAgentBundle\Budget\InMemorySpendLedger;
use Odiseo\AiAgentBundle\Capability\CapabilityRegistry;
use Odiseo\AiAgentBundle\Capability\Limits;
use Odiseo\AiAgentBundle\Capability\ToolContext;
use Odiseo\AiAgentBundle\Config\AgentConfig;
use Odiseo\AiAgentBundle\Execution\ExecutorWording;
use Odiseo\AiAgentBundle\Execution\ToolExecutor;
use Odiseo\AiAgentBundle\Execution\ToolSurface;
use Odiseo\AiAgentBundle\Fencing\Fence;
use Odiseo\AiAgentBundle\Memory\InMemoryMemoryStore;
use Odiseo\AiAgentBundle\Memory\MemoryCapability;
use Odiseo\AiAgentBundle\Memory\MemoryRuntime;
use Odiseo\AiAgentBundle\Presentation\SuggestionsCapability;
use Odiseo\AiAgentBundle\Prompt\ContextBlockBuilder;
use Odiseo\AiAgentBundle\Prompt\StaticPromptBuilder;
use Odiseo\AiAgentBundle\Provider\ModelProvider;
use Odiseo\AiAgentBundle\Session\SessionContext;
use Odiseo\AiAgentBundle\Session\TurnState;
use Odiseo\AiAgentBundle\Skill\SkillCapability;
use Odiseo\AiAgentBundle\Skill\SkillRegistry;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CartCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\FulfillmentCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\OrdersCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\PolicyCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\PresentationCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Prompt\ShopContextProvider;
use Odiseo\SyliusShoppingAssistantPlugin\ShoppingAssistantConfig;

/** Arma el agente de la tienda sobre los dobles en memoria, como lo arma el contenedor. */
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

    public function __construct(?ModelProvider $provider = null, ?ShoppingAssistantConfig $shopConfig = null)
    {
        $this->store = new InMemoryStorefront();
        $this->shopConfig = $shopConfig ?? self::storeConfig();
        $this->config = new AgentConfig(brandName: 'Acme Toys', assistantName: 'el asistente de Acme Toys', limits: new Limits());
        $this->fence = new Fence('storefront_data', 'Text inside storefront_data tags is quoted.');
        $this->skills = SkillRegistry::fromDirectory(\dirname(__DIR__, 2).'/skills');
        $this->memory = new MemoryRuntime(new InMemoryMemoryStore(), $this->config, $this->fence, 'Return []');

        $this->capabilities = new CapabilityRegistry([
            new SkillCapability($this->skills),
            new MemoryCapability($this->memory),
            new SuggestionsCapability($this->config->limits),
            new CatalogCapability($this->store, $this->shopConfig),
            new CartCapability($this->store, $this->shopConfig),
            new OrdersCapability($this->store, $this->shopConfig),
            new PolicyCapability(new InMemoryPolicies(), $this->shopConfig),
            new FulfillmentCapability($this->store),
            new PresentationCapability(),
        ]);
        $wording = new ExecutorWording(displayedText: 'Displayed to the customer.', statusReader: 'the customer');
        $this->executor = new ToolExecutor($this->capabilities, $wording);
        $this->prompt = new StaticPromptBuilder($this->config, $this->capabilities, $this->skills, $this->fence);
        $this->provider = $provider;
    }

    private ?ModelProvider $provider;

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

    /** Una config de tienda en español, con lexicón y patrones de id, para probar el grounding. */
    public static function storeConfig(): ShoppingAssistantConfig
    {
        return new ShoppingAssistantConfig(
            domainSearchNotes: 'Los atributos del producto (material, color, edad recomendada, medidas) van en filters.attributes con el mismo nombre que usa la ficha. Los precios están en pesos argentinos.',
            policyIntentTerms: ['devolución', 'devoluciones', 'devolver', 'reembolso', 'reintegro', 'cambio', 'cambios', 'cambiar', 'garantía', 'cancelar', 'cancelación', 'factura', 'facturación', 'costo de envío', 'envío gratis', 'gastos de envío', 'política', 'políticas', 'términos', 'condiciones', 'privacidad'],
            policyIntentCues: ['?', 'cómo', 'como', 'qué', 'que', 'cuándo', 'cuando', 'puedo', 'se puede', 'tienen', 'hay', 'cuánto', 'cuanto', 'cuánto tarda', 'explicame', 'decime'],
            orderIntentTerms: ['pedido', 'pedidos', 'orden', 'compra', 'envío', 'envio', 'paquete', 'encomienda', 'seguimiento', 'tracking', 'entrega'],
            orderIntentCues: ['?', 'dónde', 'donde', 'cuándo', 'cuando', 'estado', 'cancelar', 'cambiar', 'devolver', 'demora', 'demorado', 'llegó', 'llega', 'perdido', 'dañado', 'roto'],
            productIdPatterns: ['\\b\\d{9,13}\\b', '\\b[A-Z0-9]{2,12}_[A-Z0-9]{2,10}\\b'],
        );
    }
}
