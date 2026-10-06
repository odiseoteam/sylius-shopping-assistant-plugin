<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;

final readonly class SearchFilters
{
    /** The orders every catalog supports. */
    public const SORTS = ['relevance', 'price_asc', 'price_desc'];

    /** @param array<string, string> $attributes */
    public function __construct(
        public ?string $category = null,
        public ?float $minPrice = null,
        public ?float $maxPrice = null,
        public array $attributes = [],
        public string $sort = 'relevance',
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string>         $extraSorts orders the store declared
     */
    public static function fromToolInput(array $input, array $extraSorts = []): self
    {
        $attributes = [];
        foreach (\is_array($input['attributes'] ?? null) ? $input['attributes'] : [] as $name => $value) {
            if (\is_scalar($value) && '' !== trim((string) $value)) {
                $attributes[(string) $name] = trim((string) $value);
            }
        }

        $sort = Scalar::string($input['sort'] ?? null, 'relevance');

        return new self(
            category: isset($input['category']) && \is_scalar($input['category']) ? trim((string) $input['category']) : null,
            minPrice: is_numeric($input['min_price'] ?? null) ? (float) $input['min_price'] : null,
            maxPrice: is_numeric($input['max_price'] ?? null) ? (float) $input['max_price'] : null,
            attributes: $attributes,
            sort: \in_array($sort, [...self::SORTS, ...$extraSorts], true) ? $sort : 'relevance',
        );
    }
}
