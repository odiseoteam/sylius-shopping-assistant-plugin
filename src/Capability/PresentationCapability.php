<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\CapabilityInterface;
use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\CardComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\ComparisonComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\GuideComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\PlanComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation\ProductsComponent;

/**
 * Product cards: a selection, a comparison, a step-by-step plan and a guide. The model picks
 * ids and writes the reasons; price, title, image and stock come from what the session read.
 * Each card is its own component; the order here is the order of the tools in the prompt.
 */
final class PresentationCapability implements CapabilityInterface
{
    /** @var list<CardComponent> */
    private readonly array $cards;

    public function __construct()
    {
        $this->cards = [new ProductsComponent(), new ComparisonComponent(), new PlanComponent(), new GuideComponent()];
    }

    public function name(): string
    {
        return 'presentation';
    }

    public function tools(): array
    {
        return array_map(static fn (CardComponent $card) => $card->tool(), $this->cards);
    }

    public function promptFragments(): array
    {
        return [new PromptFragment(
            PromptSection::Presentation,
            '- A card names products by product_id and nothing else: title, price, image and availability are joined from what the session retrieved. Your own words go in the reason, the pros and cons, the recommendation and every label a card asks for, all in the customer\'s language.',
            priority: 10,
        )];
    }

    public function groundingRules(): array
    {
        return [];
    }

    public function components(): array
    {
        return array_map(static fn (CardComponent $card) => $card->component(), $this->cards);
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        return ToolOutcome::error(\sprintf('Unknown tool: %s', $tool));
    }
}
