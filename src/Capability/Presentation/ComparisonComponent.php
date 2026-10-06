<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;

/** Two to four finalists side by side; the host adds the price difference to the cheapest. */
final class ComparisonComponent implements CardComponent
{
    public const TOOL = 'present_comparison';

    public function tool(): ToolSpec
    {
        return new ToolSpec(
            self::TOOL,
            'Compare 2-4 finalists side by side, with pros, cons, and what each is best for. Use it once the customer has narrowed to them or asks how they differ; a fresh shortlist goes through present_products. The UI adds the price delta; your text says what the extra money buys.',
            [
                'type' => 'object',
                'properties' => [
                    'title' => CardSchema::title('comparison'),
                    'entries' => [
                        'type' => 'array',
                        'minItems' => 2,
                        'maxItems' => 4,
                        'description' => 'The finalists being compared.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'product_id' => CardSchema::productId(),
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
        );
    }

    public function component(): PresentationComponent
    {
        return new PresentationComponent(self::TOOL, 'comparison', $this->validate(...), $this->enrich(...), $this->partial(...), ChipMode::RequiredField);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validate(array $input): array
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
    private function enrich(array $payload, EnrichmentContext $context): array
    {
        $entries = [];
        foreach (Scalar::rows($payload['entries']) as $entry) {
            $product = ProductCard::resolve($context, $entry['product_id'] ?? null);
            if (null !== $product) {
                $entries[] = self::entry($product, $entry);
            }
        }
        $entries = PayloadGuard::requireAny($entries, 'comparison');
        if (\count($entries) < 2) {
            $context->note('Only one entry survived provenance; the comparison shows it alone.');
        }
        $entries = self::withPriceDelta($entries);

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
    private function partial(array $input, EnrichmentContext $context): array
    {
        $entries = [];
        foreach (Scalar::rows($input['entries'] ?? null) as $entry) {
            $product = ProductCard::seen($context, $entry['product_id'] ?? null);
            if (null !== $product) {
                $entries[] = self::entry($product, $entry);
            }
        }
        $dimensions = PayloadGuard::textList($input['dimensions'] ?? null, 6, 60);

        return array_filter([
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'dimensions' => [] !== $dimensions ? $dimensions : null,
            'entries' => self::withPriceDelta($entries),
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * @param array<string, mixed> $entry
     *
     * @return array<string, mixed>
     */
    private static function entry(Product $product, array $entry): array
    {
        return ProductCard::card($product) + [
            'pros' => PayloadGuard::textList($entry['pros'] ?? null, 4, 120),
            'cons' => PayloadGuard::textList($entry['cons'] ?? null, 3, 120),
            'best_for' => PayloadGuard::optionalText($entry['best_for'] ?? null, 80),
        ];
    }

    /**
     * The host computes the price difference to the cheapest, not the model.
     *
     * @param list<array<string, mixed>> $entries
     *
     * @return list<array<string, mixed>>
     */
    private static function withPriceDelta(array $entries): array
    {
        $prices = array_map(static fn (array $e): float => Scalar::float($e['price'] ?? null), $entries);
        $cheapest = [] === $prices ? 0.0 : min($prices);
        foreach ($entries as &$entry) {
            $entry['price_delta'] = round(Scalar::float($entry['price'] ?? null) - $cheapest, 2);
        }
        unset($entry);

        return $entries;
    }
}
