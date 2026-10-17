<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Knowledge\GuideIndex;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeBase;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeDocument;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeKind;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeSourceInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\KnowledgeCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;

/** The selling style reaches the prompt only when the store has guides. */
final class SellingStyleTest extends TestCase
{
    public function testWithGuidesTheStyleIsAddedToHowYouWork(): void
    {
        self::assertContains('- ' . ShoppingAssistantConfig::SELLING_STYLES['educational'], $this->fragments(new ShoppingAssistantConfig(), withGuides: true));
    }

    public function testWithoutGuidesItIsNot(): void
    {
        self::assertCount(1, $this->fragments(new ShoppingAssistantConfig(), withGuides: false));
    }

    public function testAStoresOwnTextReplacesItAndAnEmptyOneLeavesItOut(): void
    {
        self::assertContains('- Ask the budget first.', $this->fragments(new ShoppingAssistantConfig(sellingStyle: 'Ask the budget first.'), withGuides: true));
        self::assertCount(1, $this->fragments(new ShoppingAssistantConfig(sellingStyle: ''), withGuides: true));
    }

    public function testAStyleWrittenAsAListKeepsItsDashes(): void
    {
        self::assertContains("- Ask first.\n- Then show.", $this->fragments(new ShoppingAssistantConfig(sellingStyle: "- Ask first.\n- Then show."), withGuides: true));
    }

    /** @return list<string> */
    private function fragments(ShoppingAssistantConfig $config, bool $withGuides): array
    {
        $documents = $withGuides ? [new KnowledgeDocument('jeans', 'Jeans', 'Body.', KnowledgeKind::Guide, 'To choose jeans.')] : [];
        $source = new class($documents) implements KnowledgeSourceInterface {
            /** @param list<KnowledgeDocument> $documents */
            public function __construct(private readonly array $documents)
            {
            }

            public function documents(): iterable
            {
                return $this->documents;
            }
        };
        $capability = new KnowledgeCapability(new KnowledgeBase(), $config, new GuideIndex([$source]));

        return array_map(static fn (PromptFragment $fragment): string => $fragment->text, $capability->promptFragments());
    }
}
