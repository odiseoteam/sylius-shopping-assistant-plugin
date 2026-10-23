<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;

final readonly class SearchFilters
{
    /** The orders every catalog supports. */
    public const SORTS = ['relevance', 'price_asc', 'price_desc'];

    /**
     * @param array<string, string>                        $attributes
     * @param array<string, array{min: ?float, max: ?float}> $ranges     by the store's range name
     */
    public function __construct(
        public ?string $category = null,
        public ?float $minPrice = null,
        public ?float $maxPrice = null,
        public array $attributes = [],
        public string $sort = 'relevance',
        public array $ranges = [],
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string>         $extraSorts orders the store declared
     * @param list<string>         $rangeNames ranges the store declared; any other is dropped
     */
    public static function fromToolInput(array $input, array $extraSorts = [], array $rangeNames = []): self
    {
        $ranges = [];
        foreach (\is_array($input['ranges'] ?? null) ? $input['ranges'] : [] as $name => $bounds) {
            if (!\in_array($name, $rangeNames, true) || !\is_array($bounds)) {
                continue;
            }
            $min = is_numeric($bounds['min'] ?? null) ? (float) $bounds['min'] : null;
            $max = is_numeric($bounds['max'] ?? null) ? (float) $bounds['max'] : null;
            if (null !== $min || null !== $max) {
                $ranges[(string) $name] = ['min' => $min, 'max' => $max];
            }
        }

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
            ranges: $ranges,
        );
    }
}
