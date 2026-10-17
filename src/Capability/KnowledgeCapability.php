<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\CapabilityInterface;
use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Grounding\Matcher;
use Odiseo\AiConversationalAgentBundle\Knowledge\GuideIndex;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeBase;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeHit;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;

/**
 * The store's knowledge (policies and guides) behind `search_knowledge`, the reference's
 * `search_policies`. A question about returns, shipping or warranty forces a read first;
 * otherwise the model answers with what is usual, not what this store says. With guides, the
 * selling style says how to guide a purchase.
 */
final class KnowledgeCapability implements CapabilityInterface
{
    public const SEARCH = 'search_knowledge';

    private const MAX_RESULTS = 3;

    public function __construct(
        private readonly KnowledgeBase $knowledge,
        private readonly ShoppingAssistantConfig $config,
        private readonly GuideIndex $guides = new GuideIndex(),
    ) {
    }

    public function name(): string
    {
        return 'knowledge';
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
        $fragments = [
            new PromptFragment(
                PromptSection::HowYouWork,
                '- Answer questions about the store\'s terms (return windows, refund timing, shipping costs, delivery promises, payment methods) only from a search_knowledge or get_fulfillment_options result in this conversation, even as an aside, a term you volunteer, or one a chip presupposes; a saved memory or your own knowledge of the terms does not count. When no page covers the question, say the store has not published that and offer to contact them.',
                priority: 30,
            ),
        ];
        $style = trim($this->config->sellingStyle);
        if ('' !== $style && [] !== $this->guides->guides()) {
            // A style written as a list keeps its own dashes.
            $fragments[] = new PromptFragment(PromptSection::Guidance, str_starts_with($style, '- ') ? $style : '- ' . $style);
        }

        return $fragments;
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
        $hits = $this->knowledge->search($query, self::MAX_RESULTS);

        return new ToolOutcome($context->fenced([
            'query' => $query,
            'results' => array_map(static fn (KnowledgeHit $hit): array => array_filter([
                'id' => $hit->document->id,
                'title' => $hit->document->title,
                'url' => $hit->document->url,
                'content' => $hit->content,
            ], static fn (?string $value): bool => null !== $value), $hits),
            'result_count' => \count($hits),
        ]));
    }
}
