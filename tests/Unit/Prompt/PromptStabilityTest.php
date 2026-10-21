<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Prompt;

use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/**
 * The static prompt is the cached part: it must be byte-identical across turns and processes,
 * and each conditional line appears only when its capability is registered.
 */
final class PromptStabilityTest extends TestCase
{
    public function testTheStaticPromptIsByteIdenticalAcrossBuilds(): void
    {
        $first = (new ShoppingAssistantBuilder())->prompt->build();
        $second = (new ShoppingAssistantBuilder())->prompt->build();

        self::assertSame($first, $second);
        self::assertSame($first, (new ShoppingAssistantBuilder())->prompt->build(), 'a third process builds the same bytes');
    }

    public function testTheStoreRulesAndTheSkillIndexAreInThePrompt(): void
    {
        $builder = new ShoppingAssistantBuilder();
        $prompt = $builder->prompt->build();

        self::assertStringContainsString("You are the Acme Toys assistant for Acme Toys, talking with a customer inside the store's app or website while they shop.", $prompt);
        self::assertStringContainsString('- Stay within shopping, planning, orders, and store terms for Acme Toys.', $prompt, 'the capabilities say what the assistant does');
        self::assertStringContainsString('grouped by these categories: Toys, Christmas.', $prompt, 'the catalog categories reach the Tools section');
        self::assertStringContainsString($builder->shopConfig->domainSearchNotes, $prompt, 'the store search notes reach the Tools section');
        self::assertStringContainsString('checkout stages a summary the customer confirms in the store', $prompt);
        self::assertStringContainsString('search_knowledge or get_fulfillment_options result', $prompt);
        self::assertStringContainsString('Fill a request to buy something again from get_orders', $prompt);
        self::assertStringContainsString('present_suggestions', $prompt);

        foreach (['search-discovery', 'planning-goals', 'purchase-research', 'customer-care', 'memory-personalization'] as $skill) {
            self::assertStringContainsString($skill, $prompt, \sprintf('skill %s is indexed', $skill));
        }
    }

    public function testEveryToolIsOnTheSurfaceInAFixedOrder(): void
    {
        $tools = array_map(static fn ($tool): string => $tool->name, (new ShoppingAssistantBuilder())->capabilities->tools());

        foreach ([
            'load_skill', 'save_memory', 'recall_memories', 'present_suggestions',
            'search_products', 'get_product_details',
            'get_cart', 'add_to_cart', 'update_cart_item', 'remove_from_cart', 'checkout',
            'get_orders', 'get_order_status', 'present_order_status',
            'search_knowledge', 'get_fulfillment_options',
            'present_products', 'present_comparison', 'present_plan', 'present_guide',
        ] as $name) {
            self::assertContains($name, $tools);
        }
        self::assertSame($tools, array_map(static fn ($tool): string => $tool->name, (new ShoppingAssistantBuilder())->capabilities->tools()), 'same order every time');
    }

    public function testTheNeutralDefaultsCarryNoStoreVocabulary(): void
    {
        $config = new ShoppingAssistantConfig();
        $prompt = (new ShoppingAssistantBuilder(shopConfig: $config))->prompt->build();

        self::assertSame('', $config->domainSearchNotes);
        self::assertSame([], $config->policyIntentTerms);
        self::assertSame([], $config->orderIntentTerms);
        self::assertSame([], $config->productIdPatterns);
        self::assertStringContainsString('grouped by these categories: Toys, Christmas.', $prompt);
        self::assertStringNotContainsString('pesos argentinos', $prompt);
    }
}
