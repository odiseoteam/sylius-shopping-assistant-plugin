<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Catalog;

use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchResult;

interface CatalogReaderInterface
{
    /**
     * Best matches first, at most $limit; empty when nothing matches. A family is one result
     * (its variants are not). The total counts every match before the limit.
     */
    public function search(string $query, SearchFilters $filters, int $limit): SearchResult;

    /** The record for an id, or null. A variant id returns that variant. */
    public function details(string $productId): ?ProductDetails;

    /**
     * The catalog's top categories (root category of the products in use), sorted, in the
     * shopper's language. They go in the prompt so the model can filter by category.
     *
     * @return list<string>
     */
    public function rootCategories(): array;
}
