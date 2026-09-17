<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\Capability;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\SyliusShoppingAssistantPlugin\Model\FulfillmentOption;
use Odiseo\SyliusShoppingAssistantPlugin\Port\FulfillmentReader;

/**
 * Retiro y envío. En esta tienda el costo no depende del producto sino del código postal, así
 * que la tool lo toma como argumento opcional y, sin él, devuelve el envío sin cotizar.
 */
final class FulfillmentCapability implements Capability
{
    public const OPTIONS = 'get_fulfillment_options';

    public function __construct(private readonly FulfillmentReader $fulfillment)
    {
    }

    public function name(): string
    {
        return 'fulfillment';
    }

    public function tools(): array
    {
        return [new ToolSpec(
            self::OPTIONS,
            'Pickup and delivery options for the current cart, with the delivery cost quoted for a postal code. Pass the postal code when the customer gave one; without it the delivery option comes back unquoted.',
            [
                'type' => 'object',
                'properties' => [
                    'postal_code' => ['type' => 'string', 'maxLength' => 12, 'description' => 'Delivery postal code, when the customer gave one.'],
                ],
                'additionalProperties' => false,
            ],
        )];
    }

    public function promptFragments(): array
    {
        return [];
    }

    public function groundingRules(): array
    {
        return [];
    }

    public function components(): array
    {
        return [];
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        if (self::OPTIONS !== $tool) {
            return ToolOutcome::error(\sprintf('Unknown tool: %s', $tool));
        }

        $postalCode = $context->sanitize($input['postal_code'] ?? '', 12);
        $options = $this->fulfillment->options('' === $postalCode ? null : $postalCode);

        return new ToolOutcome($context->fenced([
            'options' => array_map(static fn (FulfillmentOption $o): array => $o->toArray(), $options),
        ]));
    }
}
