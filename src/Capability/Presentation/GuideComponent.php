<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;

/** A how-to, an idea or a buying guide, as short sections with related products and sources. */
final class GuideComponent implements CardComponent
{
    public const TOOL = 'present_guide';

    public function tool(): ToolSpec
    {
        return new ToolSpec(
            self::TOOL,
            'Show a how-to, an idea, or a buying guide as a card of short sections. Use for guidance that is not a product plan; list the store pages it was drawn from as sources.',
            [
                'type' => 'object',
                'properties' => [
                    'title' => CardSchema::title('guide'),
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
        );
    }

    public function component(): PresentationComponent
    {
        return new PresentationComponent(self::TOOL, 'guide', $this->validate(...), $this->enrich(...), $this->partial(...), ChipMode::Field);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validate(array $input): array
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
    private function enrich(array $payload, EnrichmentContext $context): array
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
    private function partial(array $input, EnrichmentContext $context): ?array
    {
        $sections = [];
        foreach (Scalar::rows($input['sections'] ?? null) as $section) {
            $heading = PayloadGuard::optionalText($section['heading'] ?? null, 80);
            $body = PayloadGuard::optionalText($section['body'] ?? null, 600);
            if (null !== $heading && null !== $body) {
                $sections[] = ['heading' => $heading, 'body' => $body];
            }
        }
        $related = [];
        foreach (PayloadGuard::textList($input['related_product_ids'] ?? null, 8, 64) as $id) {
            $product = ProductCard::seen($context, $id);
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
}
