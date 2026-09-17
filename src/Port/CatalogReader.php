<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;

interface CatalogReader
{
    /**
     * Los mejores matches, mejor primero, como mucho $limit; vacío cuando nada matchea. Una
     * familia es un resultado (sus variantes no lo son).
     *
     * @return list<Product>
     */
    public function search(string $query, SearchFilters $filters, int $limit): array;

    /** La ficha de un id, o null si no existe. El id de una variante devuelve esa variante. */
    public function details(string $productId): ?ProductDetails;

    /**
     * Los rubros del catálogo (la categoría raíz de los productos en uso), ordenados, en el
     * idioma del comprador; van al prompt para que el modelo filtre por rubro.
     *
     * @return list<string>
     */
    public function rootCategories(): array;
}
