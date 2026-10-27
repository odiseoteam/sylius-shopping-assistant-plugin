<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ScopeArea;
use Odiseo\AiConversationalAgentBundle\Capability\ScopedCapabilityInterface;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Grounding\Matcher;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Catalog\CatalogReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;

/**
 * Catalog search and details. Everything returned enters the session's provenance, variants
 * included, so the cart accepts their ids.
 */
final class CatalogCapability implements ScopedCapabilityInterface
{
    public const SEARCH = 'search_products';

    public const DETAILS = 'get_product_details';

    public function __construct(
        private readonly CatalogReaderInterface $catalog,
        private readonly ShoppingAssistantConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'catalog';
    }

    public function scopeArea(): ScopeArea
    {
        return new ScopeArea('shopping', 40);
    }

    public function tools(): array
    {
        return [
            new ToolSpec(
                self::SEARCH,
                'Search the catalog; returns products with id, title, brand, price, and availability; a product with options shows its lowest in-stock price and its options. A result is a summary, not the whole record: a spec missing from it may still be in the product\'s details (attributes or description), so check get_product_details before saying a product lacks it. Use a specific query and put stated constraints in filters. Run one search per distinct item a request names. When total_matches is above result_count the results are a sample: do not claim catalog extremes (the tallest, the cheapest, the only one) and narrow with filters or a more specific query when it matters.',
                [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => "What to look for, in the catalog's vocabulary."],
                        'filters' => [
                            'type' => 'object',
                            'description' => 'Constraints the customer stated; leave guesses in the query.',
                            'properties' => [
                                'category' => ['type' => 'string', 'description' => 'Catalog category name.'],
                                'min_price' => ['type' => 'number', 'description' => 'Lowest acceptable price.'],
                                'max_price' => ['type' => 'number', 'description' => 'Price ceiling the customer stated.'],
                                'attributes' => [
                                    'type' => 'object',
                                    'description' => 'Attribute filters as key/value pairs, e.g. {"material": "wood"}.',
                                    'additionalProperties' => ['type' => 'string'],
                                ],
                                'sort' => [
                                    'type' => 'string',
                                    'enum' => [...SearchFilters::SORTS, ...array_keys($this->config->searchSorts)],
                                    'description' => $this->sortDescription(),
                                ],
                            ] + $this->rangesProperty(),
                            'additionalProperties' => false,
                        ],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => $this->config->maxSearchResults, 'description' => 'Maximum results to return.'],
                    ],
                    'required' => ['query'],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::DETAILS,
                'Full details for one product: description, specs, and for a product with options, its variants with their ids, prices, and stock. Use for a question about one product, before comparing finalists or choosing a variant, and for a reference shaped like a catalog id.',
                [
                    'type' => 'object',
                    'properties' => [
                        'product_id' => ['type' => 'string', 'description' => 'Catalog product_id to look up.'],
                    ],
                    'required' => ['product_id'],
                    'additionalProperties' => false,
                ],
            ),
        ];
    }

    public function promptFragments(): array
    {
        $fragments = [];
        // Categories come from the catalog; the store's note adds what the catalog doesn't say.
        $categories = $this->catalog->rootCategories();
        if ([] !== $categories) {
            $fragments[] = new PromptFragment(
                PromptSection::Tools,
                \sprintf('- The catalog is grouped by these categories: %s. Pass one as filters.category when the customer names it (case and accents do not matter); product attributes go in filters.attributes under the name the product page uses.', implode(', ', $categories)),
                priority: 10,
            );
        }
        if ('' !== $this->config->domainSearchNotes) {
            $fragments[] = new PromptFragment(PromptSection::Tools, '- ' . $this->config->domainSearchNotes, priority: 11);
        }

        return [
            ...$fragments,
            new PromptFragment(
                PromptSection::Tools,
                '- When what the catalog has breaks a constraint the customer stated (a price ceiling, a date), or its records do not say whether it meets one (a colour not listed), show those items with the miss or the unknown marked on each; loosening a constraint is the customer\'s decision.',
                priority: 12,
            ),
            new PromptFragment(
                PromptSection::Tools,
                '- A product with options is quoted and bought as one of its variants; its own price is a "from" price and get_product_details lists the variants. Settle each option from what the customer said, the Session context block, or a recall result. Ask once, with the listed values as chips, only for what the customer alone knows, such as a size or a colour. When the combination they name has no variant, say so and offer the nearest listed one.',
                priority: 12,
            ),
            new PromptFragment(
                PromptSection::HowYouWork,
                '- Ground every statement about a product — its price, stock, specs — in a tool result from this conversation: search before you describe what is available, pass tools only product_id values a tool returned, and report a spec under the label the record gives it. When something is unavailable or unknown, say so; do not point the customer to other named retailers.',
                priority: 10,
            ),
            new PromptFragment(
                PromptSection::HowYouWork,
                '- Recommend what fits the customer\'s stated needs and budget and name the trade-offs. You are not there to promote.',
                priority: 11,
            ),
        ];
    }

    public function groundingRules(): array
    {
        return [
            // A product-code-like mention forces a details read, unless the session saw it.
            new GroundingRule(
                'catalog',
                self::DETAILS,
                function (string $text, TurnState $state): ?array {
                    $token = Matcher::findToken($text, $this->config->productIdPatterns);
                    if (null === $token || ShopProvenance::hasSeenProduct($state, $token)) {
                        return null;
                    }

                    return ['product_id' => $token];
                },
                static fn (array $input): string => \sprintf(
                    'Catalog record for %s, fetched by the host (the same data a %s call returns):',
                    Scalar::string($input['product_id'] ?? null),
                    self::DETAILS,
                ),
            ),
        ];
    }

    public function components(): array
    {
        return [];
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        return match ($tool) {
            self::SEARCH => $this->search($input, $context),
            self::DETAILS => $this->details($input, $context),
            default => ToolOutcome::error(\sprintf('Unknown tool: %s', $tool)),
        };
    }

    /** @param array<string, mixed> $input */
    private function search(array $input, ToolContext $context): ToolOutcome
    {
        $query = $context->sanitize($input['query'] ?? '', 300);
        $filters = SearchFilters::fromToolInput(Scalar::keyed($input['filters'] ?? null), array_keys($this->config->searchSorts), array_keys($this->config->searchRanges));
        $ceiling = min($this->config->maxSearchResults, $context->limits->maxResultsPerCall);
        $limit = $context->clampLimit($input['limit'] ?? null, $ceiling, $ceiling);

        $result = $this->catalog->search($query, $filters, $limit);
        ShopProvenance::remember($context->state, ...$result->products);

        $payload = $context->fenced([
            'query' => $query,
            'results' => array_map(static fn (Product $p): array => $p->toSummary(), $result->products),
            'result_count' => \count($result->products),
            'total_matches' => $result->total,
        ]);
        if ([] === $result->products) {
            // Every word of the query must match, so a word the catalog never uses empties it.
            $payload = 'Search returned 0 results: nothing in the catalog matched every word of this query. Run the broader retry before telling the customer it is not carried, and do not present a different product as the requested one.' . "\n" . $payload;
        }

        return new ToolOutcome($payload);
    }

    /** @param array<string, mixed> $input */
    private function details(array $input, ToolContext $context): ToolOutcome
    {
        $productId = trim(Scalar::string($input['product_id'] ?? null));
        $details = $this->catalog->details($productId);
        if (null === $details) {
            return ToolOutcome::error(\sprintf('No product with id %s.', $productId));
        }

        ShopProvenance::remember($context->state, $details->product, ...$details->variants);

        return new ToolOutcome($context->fenced($details->toPayload()));
    }

    /**
     * The store's numeric ranges, offered only when it declares one.
     *
     * @return array<string, array<string, mixed>>
     */
    private function rangesProperty(): array
    {
        if ([] === $this->config->searchRanges) {
            return [];
        }

        $properties = [];
        foreach ($this->config->searchRanges as $name => $description) {
            $properties[$name] = [
                'type' => 'object',
                'description' => $description,
                'properties' => ['min' => ['type' => 'number'], 'max' => ['type' => 'number']],
                'additionalProperties' => false,
            ];
        }

        return ['ranges' => [
            'type' => 'object',
            'description' => 'Numeric bounds, inclusive, for a measure the customer stated; put the measure here, not in the query. Products without the value are left out.',
            'properties' => $properties,
            'additionalProperties' => false,
        ]];
    }

    private function sortDescription(): string
    {
        $description = 'Result order; relevance unless the customer asked otherwise.';
        if ([] === $this->config->searchSorts) {
            return $description;
        }

        $store = [];
        foreach ($this->config->searchSorts as $name => $what) {
            $store[] = $name . ': ' . $what;
        }

        return $description . ' Store orders: ' . implode('; ', $store) . '.';
    }
}
