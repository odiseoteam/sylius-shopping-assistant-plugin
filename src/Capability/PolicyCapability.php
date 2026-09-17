<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\Capability;
use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Grounding\Matcher;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Policy;
use Odiseo\SyliusShoppingAssistantPlugin\Port\PolicyReader;
use Odiseo\SyliusShoppingAssistantPlugin\ShoppingAssistantConfig;

/**
 * Los términos de la tienda y sus guías, leídos de las páginas del CMS. Una pregunta sobre
 * devoluciones, envíos o garantía arranca de una lectura forzada: sin eso el modelo contesta
 * con lo que cree que es habitual, que no es lo que dice esta tienda.
 */
final class PolicyCapability implements Capability
{
    public const SEARCH = 'search_policies';

    private const MAX_RESULTS = 3;

    public function __construct(
        private readonly PolicyReader $policies,
        private readonly ShoppingAssistantConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'policies';
    }

    public function tools(): array
    {
        return [new ToolSpec(
            self::SEARCH,
            "Search the store's own terms and help content: returns, shipping, warranties, payment, and the buying guides.",
            [
                'type' => 'object',
                'properties' => ['query' => ['type' => 'string', 'description' => 'The term or topic to look up.']],
                'required' => ['query'],
                'additionalProperties' => false,
            ],
        )];
    }

    public function promptFragments(): array
    {
        return [
            new PromptFragment(
                PromptSection::HowYouWork,
                '- Answer questions about the store\'s terms (return windows, refund timing, shipping costs, delivery promises, payment methods) only from a search_policies or get_fulfillment_options result in this conversation, even as an aside, a term you volunteer, or one a chip presupposes; a saved memory or your own knowledge of the terms does not count. When no page covers the question, say the store has not published that and offer to contact them.',
                priority: 30,
            ),
        ];
    }

    public function groundingRules(): array
    {
        return [new GroundingRule(
            'policy',
            self::SEARCH,
            fn (string $text, TurnState $state): ?array => Matcher::matchesTermsAndCues(
                $text,
                $this->config->policyIntentTerms,
                $this->config->policyIntentCues,
            ) ? ['query' => $text] : null,
            static fn (array $input): string => \sprintf(
                'Store terms matching this question, fetched by the host (the same data a %s call returns):',
                self::SEARCH,
            ),
        )];
    }

    public function components(): array
    {
        return [];
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        if (self::SEARCH !== $tool) {
            return ToolOutcome::error(\sprintf('Unknown tool: %s', $tool));
        }

        $query = $context->sanitize($input['query'] ?? '', 200);
        $policies = $this->policies->search($query, self::MAX_RESULTS);

        return new ToolOutcome($context->fenced([
            'query' => $query,
            'policies' => array_map(static fn (Policy $p): array => $p->toArray(), $policies),
            'result_count' => \count($policies),
        ]));
    }
}
