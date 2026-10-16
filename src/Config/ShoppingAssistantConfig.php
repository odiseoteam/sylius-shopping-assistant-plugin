<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Config;

/**
 * Store settings: search notes for the prompt, grounding lexicons in the shopper's language,
 * product id patterns, cart caps and the chip notes of the cards. Defaults are neutral (no
 * lexicon, no grounding). Constant per process, since it changes the cached prompt.
 *
 * Setting a list replaces the default.
 */
final readonly class ShoppingAssistantConfig
{
    /**
     * What each card of the shop's widget already shows and which chips fit beside it, by
     * component. A store that changes a card in its widget replaces its note.
     */
    public const CHIP_NOTES = [
        'products' => 'The card already shows each product with its add button. Its chips act on the products shown: add a named one, narrow them, compare two of them or ask about one; none asks to see a product the card already shows or more of the same, and none is about the cart unless it has items.',
        'comparison' => 'The card already shows the products side by side. Its chips choose or add one of them, ask about a difference or look for an alternative; none asks for this comparison again.',
        'checkout' => 'The card already shows the cart with its own checkout button, so no chip offers to check out, pay or see the cart ("Check out", "Pay now", "View cart"). Its chips are other steps: change a quantity, remove an item, keep shopping or ask about shipping.',
    ];

    /**
     * @param list<string> $policyIntentTerms
     * @param list<string> $policyIntentCues
     * @param list<string> $orderIntentTerms
     * @param list<string> $orderIntentCues
     * @param list<string> $productIdPatterns
     * @param array<string, string> $searchSorts store result orders, by name, with the description the model sees
     * @param array<string, string> $chipNotes   by component; an empty note is left out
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
        public array $chipNotes = self::CHIP_NOTES,
    ) {
    }

    public function chipNote(string $component): string
    {
        return $this->chipNotes[$component] ?? '';
    }
}
