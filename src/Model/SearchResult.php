<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

/** One page of a catalog search: the best matches and how many matched before the limit. */
final readonly class SearchResult
{
    /** @param list<Product> $products */
    public function __construct(
        public array $products,
        public int $total,
    ) {
    }
}
