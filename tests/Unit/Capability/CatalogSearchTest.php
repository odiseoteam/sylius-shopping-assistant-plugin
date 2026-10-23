<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\CatalogCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\ShoppingAssistantBuilder;

/** What search_products tells the model about the size of the match. */
final class CatalogSearchTest extends TestCase
{
    public function testTheSearchReportsEveryMatchBeyondTheLimit(): void
    {
        $builder = new ShoppingAssistantBuilder();

        // "a" is in "Wooden train" and in "Christmas bauble set".
        $outcome = $builder->executor->execute(CatalogCapability::SEARCH, ['query' => 'a', 'limit' => 1], $builder->context(new TurnState()));
        $payload = $this->payload($outcome->resultText);

        self::assertSame(1, $payload['result_count']);
        self::assertSame(2, $payload['total_matches']);
    }

    public function testTheToolTellsTheModelThatASmallerCountIsASample(): void
    {
        $tools = (new ShoppingAssistantBuilder())->capabilities->tools();
        $search = array_values(array_filter($tools, static fn ($tool): bool => CatalogCapability::SEARCH === $tool->name))[0];

        self::assertStringContainsString('total_matches', $search->description);
    }

    public function testTheToolOffersTheStoreSortsWithTheirDescription(): void
    {
        $builder = new ShoppingAssistantBuilder(shopConfig: new ShoppingAssistantConfig(searchSorts: ['height_desc' => 'tallest first']));
        $search = array_values(array_filter($builder->capabilities->tools(), static fn ($tool): bool => CatalogCapability::SEARCH === $tool->name))[0];
        $sort = Dig::array($search->inputSchema, 'properties', 'filters', 'properties', 'sort');

        self::assertSame(['relevance', 'price_asc', 'price_desc', 'height_desc'], $sort['enum']);
        self::assertStringContainsString('height_desc: tallest first', Dig::string($sort, 'description'));
    }

    public function testTheToolOffersTheStoreRangesOnlyWhenTheStoreDeclaresOne(): void
    {
        $search = fn (ShoppingAssistantConfig $config) => array_values(array_filter((new ShoppingAssistantBuilder(shopConfig: $config))->capabilities->tools(), static fn ($tool): bool => CatalogCapability::SEARCH === $tool->name))[0];

        $ranges = Dig::array($search(new ShoppingAssistantConfig(searchRanges: ['height_cm' => 'height in centimetres']))->inputSchema, 'properties', 'filters', 'properties', 'ranges');
        self::assertSame('height in centimetres', Dig::string($ranges, 'properties', 'height_cm', 'description'));
        self::assertArrayNotHasKey('ranges', Dig::array($search(new ShoppingAssistantConfig())->inputSchema, 'properties', 'filters', 'properties'));
    }

    /** @return array<string, mixed> */
    private function payload(string $fenced): array
    {
        $json = substr($fenced, (int) strpos($fenced, '{'), (int) strrpos($fenced, '}') - (int) strpos($fenced, '{') + 1);
        /** @var array<string, mixed> $payload */
        $payload = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);

        return $payload;
    }
}
