<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\Capability;
use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Scalar;

/**
 * Product cards: a selection, a comparison, a step-by-step plan and a guide. The model picks
 * ids and writes the reasons; price, title, image and stock come from what the session read.
 */
final class PresentationCapability implements Capability
{
    public const PRODUCTS = 'present_products';

    public const COMPARISON = 'present_comparison';

    public const PLAN = 'present_plan';

    public const GUIDE = 'present_guide';

    public function name(): string
    {
        return 'presentation';
    }

    public function tools(): array
    {
        $productId = ['type' => 'string', 'description' => 'product_id returned by a tool this session.'];
        $title = static fn (string $what): array => ['type' => 'string', 'maxLength' => 80, 'description' => \sprintf('Short heading for the %s.', $what)];

        return [
            new ToolSpec(
                self::PRODUCTS,
                "Show products from this session's results as cards; the UI fills in title, price, and image. Layout: carousel by default, list when order matters. Each pick's reason is the one judgment of yours on the card.",
                [
                    'type' => 'object',
                    'properties' => [
                        'title' => $title('set of cards'),
                        'layout' => ['type' => 'string', 'enum' => ['carousel', 'list'], 'description' => 'Card layout; carousel when omitted.'],
                        'picks' => [
                            'type' => 'array',
                            'minItems' => 1,
                            'maxItems' => 12,
                            'description' => 'Products to show, recommended pick first.',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'product_id' => $productId,
                                    'reason' => ['type' => 'string', 'maxLength' => 140, 'description' => 'One clause tying the pick to a stated need.'],
                                ],
                                'required' => ['product_id'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['picks'],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
            new ToolSpec(
                self::COMPARISON,
                'Compare 2-4 finalists side by side, with pros, cons, and what each is best for. Use it once the customer has narrowed to them or asks how they differ; a fresh shortlist goes through present_products. The UI adds the price delta; your text says what the extra money buys.',
                [
                    'type' => 'object',
                    'properties' => [
                        'title' => $title('comparison'),
                        'entries' => [
                            'type' => 'array',
                            'minItems' => 2,
                            'maxItems' => 4,
                            'description' => 'The finalists being compared.',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'product_id' => $productId,
                                    'pros' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 4, 'description' => 'Short advantages, from tool results.'],
                                    'cons' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 3, 'description' => 'Short drawbacks, from tool results.'],
                                    'best_for' => ['type' => 'string', 'maxLength' => 80, 'description' => 'Who or what this option suits best.'],
                                ],
                                'required' => ['product_id'],
                                'additionalProperties' => false,
                            ],
                        ],
                        'dimensions' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 6, 'description' => 'The dimensions the customer is weighing.'],
                        'recommended_product_id' => ['type' => 'string', 'description' => 'The entry you recommend.'],
                    ],
                    'required' => ['entries'],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
            new ToolSpec(
                self::PLAN,
                "Show a plan toward the customer's goal as steps with products attached. When no step will ever carry a product, the answer is know-how; use present_guide.",
                [
                    'type' => 'object',
                    'properties' => [
                        'title' => $title('plan'),
                        'intro' => ['type' => 'string', 'maxLength' => 240, 'description' => 'One or two lines of framing, assumptions included.'],
                        'steps' => [
                            'type' => 'array',
                            'minItems' => 1,
                            'maxItems' => 12,
                            'description' => "The plan's steps, in working order.",
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'label' => ['type' => 'string', 'maxLength' => 120, 'description' => "Step name in the customer's words."],
                                    'detail' => ['type' => 'string', 'maxLength' => 240, 'description' => 'One line on what the step covers.'],
                                    'product_ids' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 8, 'description' => 'Items for this step, your pick first.'],
                                ],
                                'required' => ['label'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['title', 'steps'],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
            new ToolSpec(
                self::GUIDE,
                'Show a how-to, an idea, or a buying guide as a card of short sections. Use for guidance that is not a product plan; list the store pages it was drawn from as sources.',
                [
                    'type' => 'object',
                    'properties' => [
                        'title' => $title('guide'),
                        'sections' => [
                            'type' => 'array',
                            'minItems' => 1,
                            'maxItems' => 8,
                            'description' => 'Sections of one to three sentences each.',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'heading' => ['type' => 'string', 'maxLength' => 80, 'description' => 'Section heading.'],
                                    'body' => ['type' => 'string', 'maxLength' => 600, 'description' => 'Section text.'],
                                ],
                                'required' => ['heading', 'body'],
                                'additionalProperties' => false,
                            ],
                        ],
                        'related_product_ids' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 8, 'description' => 'Products from this session the guide relates to.'],
                        'sources' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 5, 'description' => 'Store pages the sections were drawn from.'],
                    ],
                    'required' => ['title', 'sections'],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
        ];
    }

    public function promptFragments(): array
    {
        return [new PromptFragment(
            PromptSection::Presentation,
            '- A card names products by product_id and nothing else: title, price, image and availability are joined from what the session retrieved. Your own words go in the reason, the pros and cons, the recommendation and every label a card asks for, all in the customer\'s language.',
            priority: 10,
        )];
    }

    public function groundingRules(): array
    {
        return [];
    }

    public function components(): array
    {
        return [
            new PresentationComponent(self::PRODUCTS, 'products', $this->validateProducts(...), $this->enrichProducts(...), $this->partialProducts(...)),
            new PresentationComponent(self::COMPARISON, 'comparison', $this->validateComparison(...), $this->enrichComparison(...), $this->partialComparison(...)),
            new PresentationComponent(self::PLAN, 'plan', $this->validatePlan(...), $this->enrichPlan(...), $this->partialPlan(...)),
            new PresentationComponent(self::GUIDE, 'guide', $this->validateGuide(...), $this->enrichGuide(...), $this->partialGuide(...)),
        ];
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        return ToolOutcome::error(\sprintf('Unknown tool: %s', $tool));
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validateProducts(array $input): array
    {
        $layout = $input['layout'] ?? 'carousel';

        return [
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'layout' => \in_array($layout, ['carousel', 'list'], true) ? $layout : 'carousel',
            'picks' => PayloadGuard::rows($input['picks'] ?? null, 'picks', 12),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichProducts(array $payload, EnrichmentContext $context): array
    {
        $picks = [];
        foreach (Scalar::rows($payload['picks']) as $pick) {
            $product = ProductCard::resolve($context, $pick['product_id'] ?? null);
            if (null !== $product) {
                $picks[] = ProductCard::card($product) + ['reason' => PayloadGuard::optionalText($pick['reason'] ?? null, 140)];
            }
        }

        return array_filter([
            'title' => $payload['title'],
            'layout' => $payload['layout'],
            'picks' => PayloadGuard::requireAny($picks, 'shortlist'),
        ], static fn (mixed $v): bool => null !== $v);
    }

    // Partial frames: the final card's shape with what is written so far. Only ids the session
    // saw get in; unknown or half-written ids are skipped silently. Nothing is rejected here:
    // the full call's validation reports an empty result.

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function partialProducts(array $input, EnrichmentContext $context): array
    {
        $picks = [];
        foreach (self::partialRows($input['picks'] ?? null) as $pick) {
            $product = self::seen($context, $pick['product_id'] ?? null);
            if (null !== $product) {
                $picks[] = ProductCard::card($product) + ['reason' => PayloadGuard::optionalText($pick['reason'] ?? null, 140)];
            }
        }
        $layout = $input['layout'] ?? 'carousel';

        return array_filter([
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'layout' => \in_array($layout, ['carousel', 'list'], true) ? $layout : 'carousel',
            'picks' => $picks,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validateComparison(array $input): array
    {
        return [
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'entries' => PayloadGuard::rows($input['entries'] ?? null, 'entries', 4, 2),
            'dimensions' => PayloadGuard::textList($input['dimensions'] ?? null, 6, 60),
            'recommended_product_id' => PayloadGuard::optionalText($input['recommended_product_id'] ?? null, 64),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichComparison(array $payload, EnrichmentContext $context): array
    {
        $entries = [];
        foreach (Scalar::rows($payload['entries']) as $entry) {
            $product = ProductCard::resolve($context, $entry['product_id'] ?? null);
            if (null !== $product) {
                $entries[] = ProductCard::card($product) + [
                    'pros' => PayloadGuard::textList($entry['pros'] ?? null, 4, 120),
                    'cons' => PayloadGuard::textList($entry['cons'] ?? null, 3, 120),
                    'best_for' => PayloadGuard::optionalText($entry['best_for'] ?? null, 80),
                ];
            }
        }
        $entries = PayloadGuard::requireAny($entries, 'comparison');
        if (\count($entries) < 2) {
            $context->note('Only one entry survived provenance; the comparison shows it alone.');
        }

        // The host computes the price difference to the cheapest, not the model.
        $prices = array_map(static fn (array $e): float => Scalar::float($e['price'] ?? null), $entries);
        $cheapest = [] === $prices ? 0.0 : min($prices);
        foreach ($entries as &$entry) {
            $entry['price_delta'] = round(Scalar::float($entry['price'] ?? null) - $cheapest, 2);
        }
        unset($entry);

        $recommended = Scalar::nullableString($payload['recommended_product_id']);
        $ids = array_column($entries, 'product_id');
        if (null !== $recommended && !\in_array($recommended, $ids, true)) {
            $context->note(\sprintf('recommended_product_id %s is not among the entries shown; it was dropped.', $recommended));
            $recommended = null;
        }

        return array_filter([
            'title' => $payload['title'],
            'dimensions' => [] !== $payload['dimensions'] ? $payload['dimensions'] : null,
            'entries' => $entries,
            'recommended_product_id' => $recommended,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function partialComparison(array $input, EnrichmentContext $context): array
    {
        $entries = [];
        foreach (self::partialRows($input['entries'] ?? null) as $entry) {
            $product = self::seen($context, $entry['product_id'] ?? null);
            if (null !== $product) {
                $entries[] = ProductCard::card($product) + [
                    'pros' => PayloadGuard::textList($entry['pros'] ?? null, 4, 120),
                    'cons' => PayloadGuard::textList($entry['cons'] ?? null, 3, 120),
                    'best_for' => PayloadGuard::optionalText($entry['best_for'] ?? null, 80),
                ];
            }
        }
        $prices = array_map(static fn (array $e): float => Scalar::float($e['price'] ?? null), $entries);
        $cheapest = [] === $prices ? 0.0 : min($prices);
        foreach ($entries as &$entry) {
            $entry['price_delta'] = round(Scalar::float($entry['price'] ?? null) - $cheapest, 2);
        }
        unset($entry);
        $dimensions = PayloadGuard::textList($input['dimensions'] ?? null, 6, 60);

        return array_filter([
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'dimensions' => [] !== $dimensions ? $dimensions : null,
            'entries' => $entries,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validatePlan(array $input): array
    {
        $steps = [];
        foreach (PayloadGuard::rows($input['steps'] ?? null, 'steps', 12) as $step) {
            $steps[] = [
                'label' => PayloadGuard::text($step['label'] ?? null, 120, 'label'),
                'detail' => PayloadGuard::optionalText($step['detail'] ?? null, 240),
                'product_ids' => PayloadGuard::textList($step['product_ids'] ?? null, 8, 64),
            ];
        }

        return [
            'title' => PayloadGuard::text($input['title'] ?? null, 80, 'title'),
            'intro' => PayloadGuard::optionalText($input['intro'] ?? null, 240),
            'steps' => $steps,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichPlan(array $payload, EnrichmentContext $context): array
    {
        $steps = [];
        foreach (Scalar::rows($payload['steps']) as $step) {
            $products = [];
            foreach (\is_array($step['product_ids'] ?? null) ? $step['product_ids'] : [] as $id) {
                $product = ProductCard::resolve($context, $id);
                if (null !== $product) {
                    $products[] = ProductCard::card($product);
                }
            }
            $steps[] = array_filter([
                'label' => $step['label'] ?? null,
                'detail' => $step['detail'] ?? null,
                'products' => $products,
            ], static fn (mixed $v): bool => null !== $v);
        }

        return array_filter([
            'title' => $payload['title'],
            'intro' => $payload['intro'],
            'steps' => $steps,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function partialPlan(array $input, EnrichmentContext $context): array
    {
        $steps = [];
        foreach (self::partialRows($input['steps'] ?? null) as $step) {
            $label = PayloadGuard::optionalText($step['label'] ?? null, 120);
            if (null === $label) {
                continue;
            }
            $products = [];
            foreach (PayloadGuard::textList($step['product_ids'] ?? null, 8, 64) as $id) {
                $product = self::seen($context, $id);
                if (null !== $product) {
                    $products[] = ProductCard::card($product);
                }
            }
            $steps[] = array_filter([
                'label' => $label,
                'detail' => PayloadGuard::optionalText($step['detail'] ?? null, 240),
                'products' => $products,
            ], static fn (mixed $v): bool => null !== $v);
        }

        return array_filter([
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'intro' => PayloadGuard::optionalText($input['intro'] ?? null, 240),
            'steps' => $steps,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validateGuide(array $input): array
    {
        $sections = [];
        foreach (PayloadGuard::rows($input['sections'] ?? null, 'sections', 8) as $section) {
            $sections[] = [
                'heading' => PayloadGuard::text($section['heading'] ?? null, 80, 'heading'),
                'body' => PayloadGuard::text($section['body'] ?? null, 600, 'body'),
            ];
        }

        return [
            'title' => PayloadGuard::text($input['title'] ?? null, 80, 'title'),
            'sections' => $sections,
            'related_product_ids' => PayloadGuard::textList($input['related_product_ids'] ?? null, 8, 64),
            'sources' => PayloadGuard::textList($input['sources'] ?? null, 5, 120),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichGuide(array $payload, EnrichmentContext $context): array
    {
        $related = [];
        foreach (\is_array($payload['related_product_ids']) ? $payload['related_product_ids'] : [] as $id) {
            $product = ProductCard::resolve($context, $id);
            if (null !== $product) {
                $related[] = ProductCard::card($product);
            }
        }

        return array_filter([
            'title' => $payload['title'],
            'sections' => $payload['sections'],
            'related_products' => [] !== $related ? $related : null,
            'sources' => [] !== $payload['sources'] ? $payload['sources'] : null,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|null
     */
    private function partialGuide(array $input, EnrichmentContext $context): ?array
    {
        $sections = [];
        foreach (self::partialRows($input['sections'] ?? null) as $section) {
            $heading = PayloadGuard::optionalText($section['heading'] ?? null, 80);
            $body = PayloadGuard::optionalText($section['body'] ?? null, 600);
            if (null !== $heading && null !== $body) {
                $sections[] = ['heading' => $heading, 'body' => $body];
            }
        }
        $related = [];
        foreach (PayloadGuard::textList($input['related_product_ids'] ?? null, 8, 64) as $id) {
            $product = self::seen($context, $id);
            if (null !== $product) {
                $related[] = ProductCard::card($product);
            }
        }
        $title = PayloadGuard::optionalText($input['title'] ?? null, 80);
        if (null === $title && [] === $sections) {
            return null;
        }

        return array_filter([
            'title' => $title,
            'sections' => $sections,
            'related_products' => [] !== $related ? $related : null,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /** @return list<array<string, mixed>> */
    private static function partialRows(mixed $value): array
    {
        return Scalar::rows($value);
    }

    /** The session's product for an id, with no note when missing. */
    private static function seen(EnrichmentContext $context, mixed $rawId): ?Product
    {
        $id = \is_scalar($rawId) ? trim((string) $rawId) : '';

        return '' === $id ? null : Provenance::product($context->tools->state, $id);
    }
}
