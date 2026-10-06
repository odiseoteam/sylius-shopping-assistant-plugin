<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;

/** A selection of products as cards, each with the model's reason for the pick. */
final class ProductsComponent implements CardComponent
{
    public const TOOL = 'present_products';

    public function tool(): ToolSpec
    {
        return new ToolSpec(
            self::TOOL,
            "Show products from this session's results as cards; the UI fills in title, price, and image. Layout: carousel by default, list when order matters. Each pick's reason is the one judgment of yours on the card.",
            [
                'type' => 'object',
                'properties' => [
                    'title' => CardSchema::title('set of cards'),
                    'layout' => ['type' => 'string', 'enum' => ['carousel', 'list'], 'description' => 'Card layout; carousel when omitted.'],
                    'picks' => [
                        'type' => 'array',
                        'minItems' => 1,
                        'maxItems' => 12,
                        'description' => 'Products to show, recommended pick first.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'product_id' => CardSchema::productId(),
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
        );
    }

    public function component(): PresentationComponent
    {
        return new PresentationComponent(self::TOOL, 'products', $this->validate(...), $this->enrich(...), $this->partial(...), ChipMode::RequiredField);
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
            'layout' => self::layout($input),
            'picks' => PayloadGuard::rows($input['picks'] ?? null, 'picks', 12),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrich(array $payload, EnrichmentContext $context): array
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

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function partial(array $input, EnrichmentContext $context): array
    {
        $picks = [];
        foreach (Scalar::rows($input['picks'] ?? null) as $pick) {
            $product = ProductCard::seen($context, $pick['product_id'] ?? null);
            if (null !== $product) {
                $picks[] = ProductCard::card($product) + ['reason' => PayloadGuard::optionalText($pick['reason'] ?? null, 140)];
            }
        }

        return array_filter([
            'title' => PayloadGuard::optionalText($input['title'] ?? null, 80),
            'layout' => self::layout($input),
            'picks' => $picks,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /** @param array<string, mixed> $input */
    private static function layout(array $input): string
    {
        $layout = $input['layout'] ?? 'carousel';

        return \in_array($layout, ['carousel', 'list'], true) ? $layout : 'carousel';
    }
}
