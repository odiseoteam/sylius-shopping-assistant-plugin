<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Config;

/**
 * Store settings: search notes for the prompt, grounding lexicons in the shopper's language,
 * product id patterns and cart caps. Defaults are neutral (no lexicon, no grounding). Constant
 * per process, since it changes the cached prompt.
 *
 * Setting a list replaces the default.
 */
final readonly class ShoppingAssistantConfig
{
    /**
     * @param list<string> $policyIntentTerms
     * @param list<string> $policyIntentCues
     * @param list<string> $orderIntentTerms
     * @param list<string> $orderIntentCues
     * @param list<string> $productIdPatterns
     * @param array<string, string> $searchSorts store result orders, by name, with the description the model sees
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
        public array $searchSorts = [],
    ) {
    }
}
