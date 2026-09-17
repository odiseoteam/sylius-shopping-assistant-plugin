<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin;

/**
 * Lo que cada tienda le fija al plugin: notas de búsqueda para el prompt, lexicones de
 * grounding en el idioma del comprador, patrones de id de producto y topes del carrito.
 * Los defaults son neutros (sin lexicón el grounding no dispara; los rubros salen del
 * catálogo, no de acá). Constante dentro del proceso: cambia bytes del prompt cacheado.
 *
 * Asignar una lista reemplaza el default, no lo extiende.
 */
final readonly class ShoppingAssistantConfig
{
    /**
     * @param list<string> $policyIntentTerms
     * @param list<string> $policyIntentCues
     * @param list<string> $orderIntentTerms
     * @param list<string> $orderIntentCues
     * @param list<string> $productIdPatterns
     */
    public function __construct(
        public string $domainSearchNotes = '',
        public array $policyIntentTerms = [],
        public array $policyIntentCues = [],
        public array $orderIntentTerms = [],
        public array $orderIntentCues = [],
        public array $productIdPatterns = [],
        public int $maxQuantityPerItem = 24,
        public int $maxCartLines = 100,
        public int $maxSearchResults = 8,
    ) {
    }
}
