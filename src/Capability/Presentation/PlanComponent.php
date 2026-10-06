<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;

/** A plan toward the customer's goal, as steps with products attached. */
final class PlanComponent implements CardComponent
{
    public const TOOL = 'present_plan';

    public function tool(): ToolSpec
    {
        return new ToolSpec(
            self::TOOL,
            "Show a plan toward the customer's goal as steps with products attached. When no step will ever carry a product, the answer is know-how; use present_guide.",
            [
                'type' => 'object',
                'properties' => [
                    'title' => CardSchema::title('plan'),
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
        );
    }

    public function component(): PresentationComponent
    {
        return new PresentationComponent(self::TOOL, 'plan', $this->validate(...), $this->enrich(...), $this->partial(...), ChipMode::Field);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validate(array $input): array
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
    private function enrich(array $payload, EnrichmentContext $context): array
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
    private function partial(array $input, EnrichmentContext $context): array
    {
        $steps = [];
        foreach (Scalar::rows($input['steps'] ?? null) as $step) {
            $label = PayloadGuard::optionalText($step['label'] ?? null, 120);
            if (null === $label) {
                continue;
            }
            $products = [];
            foreach (PayloadGuard::textList($step['product_ids'] ?? null, 8, 64) as $id) {
                $product = ProductCard::seen($context, $id);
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
}
