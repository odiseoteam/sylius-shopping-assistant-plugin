<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Knowledge\KnowledgeBase;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\KnowledgeCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;

/** The selling style reaches the prompt whether or not the store has guides. */
final class SellingStyleTest extends TestCase
{
    public function testTheStyleIsAddedEvenWithoutGuides(): void
    {
        self::assertContains(ShoppingAssistantConfig::SELLING_STYLES['educational'], $this->fragments(new ShoppingAssistantConfig()));
    }

    public function testItsGuideInstructionOnlyAppliesToTheGuidesListed(): void
    {
        self::assertStringStartsWith('- When someone asks for a category listed under Guides', ShoppingAssistantConfig::SELLING_STYLES['educational']);
        self::assertStringContainsString('never from memory', ShoppingAssistantConfig::SELLING_STYLES['educational']);
    }

    public function testAStoresOwnTextReplacesItAndAnEmptyOneLeavesItOut(): void
    {
        self::assertContains('- Ask the budget first.', $this->fragments(new ShoppingAssistantConfig(sellingStyle: 'Ask the budget first.')));
        self::assertCount(1, $this->fragments(new ShoppingAssistantConfig(sellingStyle: '')));
    }

    public function testAStyleWrittenAsAListKeepsItsDashes(): void
    {
        self::assertContains("- Ask first.\n- Then show.", $this->fragments(new ShoppingAssistantConfig(sellingStyle: "- Ask first.\n- Then show.")));
    }

    /** @return list<string> */
    private function fragments(ShoppingAssistantConfig $config): array
    {
        $capability = new KnowledgeCapability(new KnowledgeBase(), $config);

        return array_map(static fn (PromptFragment $fragment): string => $fragment->text, $capability->promptFragments());
    }
}
