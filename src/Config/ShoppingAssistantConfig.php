<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Config;

/**
 * Store settings: search notes for the prompt, grounding lexicons in the shopper's language,
 * product id patterns, cart caps, the chip notes of the cards and the selling style. Defaults are neutral (no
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

    /** A store's paragraph is part of the cached prompt: this keeps it short. */
    public const MAX_SELLING_STYLE_CHARS = 1200;

    /**
     * How the assistant sells, by preset. A store picks one or writes its own paragraph. What it
     * says about guides only applies to a category listed under Guides, so a store without
     * guides gets the rest.
     */
    public const SELLING_STYLES = [
        'off' => '',
        'educational' => <<<'TEXT'
            - When someone asks for a category listed under Guides without saying what they need, list up to three of its criteria as bullets before showing products, each with all the options the guide gives (the example shows only the format: "- **Size:** S, M, L or XL"), and put the answers to the first one in the chips, grouped when there are more than four.
            - Then ask one criterion per turn, in the order you listed them, until you have them all, with a way out such as "Show me options" in the chips. Do not show products until you have them all, unless the customer asks to see them.
            - When you suggest what goes with something, search the catalog for it and show it. When you say how much of something is needed, take the amount from a guide or the product's details, never from memory, and show the product.
            TEXT,
    ];

    /**
     * @param list<string> $policyIntentTerms
     * @param list<string> $policyIntentCues
     * @param list<string> $orderIntentTerms
     * @param list<string> $orderIntentCues
     * @param list<string> $productIdPatterns
     * @param array<string, string> $searchSorts store result orders, by name, with the description the model sees
     * @param array<string, string> $chipNotes   by component; an empty note is left out
     * @param string                $sellingStyle empty leaves it out
     * @param array<string, string> $searchRanges store numeric ranges, by name, with the description the model sees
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
        public string $sellingStyle = self::SELLING_STYLES['educational'],
        public array $searchRanges = [],
    ) {
    }

    /**
     * The paragraph a store's selling style resolves to: the store's text for the preset, else the
     * plugin's.
     *
     * @param array<string, ?string> $presets
     */
    public static function sellingStyleText(string $preset, array $presets): string
    {
        return 'off' === $preset ? '' : $presets[$preset] ?? self::SELLING_STYLES[$preset] ?? '';
    }

    public function chipNote(string $component): string
    {
        return $this->chipNotes[$component] ?? '';
    }
}
