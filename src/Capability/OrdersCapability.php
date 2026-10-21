<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Capability\PromptFragment;
use Odiseo\AiConversationalAgentBundle\Capability\PromptSection;
use Odiseo\AiConversationalAgentBundle\Capability\ScopeArea;
use Odiseo\AiConversationalAgentBundle\Capability\ScopedCapabilityInterface;
use Odiseo\AiConversationalAgentBundle\Capability\ToolContext;
use Odiseo\AiConversationalAgentBundle\Capability\ToolSpec;
use Odiseo\AiConversationalAgentBundle\Execution\DomainErrorMapperInterface;
use Odiseo\AiConversationalAgentBundle\Execution\ExecutorWording;
use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Grounding\GroundingRule;
use Odiseo\AiConversationalAgentBundle\Grounding\Matcher;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationRefusedException;
use Odiseo\AiConversationalAgentBundle\Session\SeenRecord;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\SignInRequiredException;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Order\OrderReaderInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;

/**
 * The customer's order history. Ordered items count as provenance, so "buy it again" needs no
 * search. Guests have no history: the tool tells the model to ask them to sign in.
 */
final class OrdersCapability implements ScopedCapabilityInterface, DomainErrorMapperInterface
{
    public const LIST = 'get_orders';

    public const STATUS = 'get_order_status';

    public const PRESENT = 'present_order_status';

    private const MAX_ORDERS = 20;

    public function __construct(
        private readonly OrderReaderInterface $orders,
        private readonly ShoppingAssistantConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'orders';
    }

    public function scopeArea(): ScopeArea
    {
        return new ScopeArea('orders', 20);
    }

    public function tools(): array
    {
        return [
            new ToolSpec(
                self::LIST,
                'Recent orders with status, payment and shipping state. Use for a status question that names no order and for a request to buy something again.',
                [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_ORDERS, 'description' => 'Maximum orders to return.'],
                    ],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::STATUS,
                'Status, items, and tracking for one order the customer named.',
                [
                    'type' => 'object',
                    'properties' => ['order_id' => ['type' => 'string', 'description' => 'Order number to look up.']],
                    'required' => ['order_id'],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::PRESENT,
                'Show the status card for one order; the UI fills in the order data. Every answer about where an order stands goes through it. When several orders are in flight, send one card per order in the same round.',
                [
                    'type' => 'object',
                    'properties' => [
                        'order_id' => ['type' => 'string', 'description' => 'Order number from get_orders or get_order_status.'],
                        'summary' => ['type' => 'string', 'maxLength' => 300, 'description' => 'Current state and expected date, in a sentence.'],
                        'next_step' => ['type' => 'string', 'maxLength' => 200, 'description' => 'The one concrete thing the customer can do next.'],
                    ],
                    'required' => ['order_id', 'summary'],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
        ];
    }

    public function promptFragments(): array
    {
        return [new PromptFragment(
            PromptSection::Tools,
            '- Fill a request to buy something again from get_orders. Confirm which item only when more than one past item fits, and mention a price that has moved noticeably since they last paid it; today\'s price is the one the cart or a product read returns, not the one on the order.',
            priority: 30,
        )];
    }

    public function groundingRules(): array
    {
        return [new GroundingRule(
            'orders',
            self::LIST,
            fn (string $text, TurnState $state): ?array => Matcher::matchesTermsAndCues(
                $text,
                $this->config->orderIntentTerms,
                $this->config->orderIntentCues,
            ) ? [] : null,
            static fn (array $input): string => 'Recent orders for this turn, fetched by the host (the same data a get_orders call returns):',
        )];
    }

    public function components(): array
    {
        return [new PresentationComponent(self::PRESENT, 'order_status', $this->validateStatus(...), $this->enrichStatus(...), chips: ChipMode::Field, chipNote: $this->config->chipNote('order_status'))];
    }

    public function mapError(\Throwable $error, ExecutorWording $wording): ?ToolOutcome
    {
        if ($error instanceof SignInRequiredException) {
            return ToolOutcome::error('Order history needs a signed-in customer and this session is a guest. Ask the customer to sign in to their account and try again; do not guess at any order.');
        }

        return null;
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        return match ($tool) {
            self::LIST => $this->list($input, $context),
            self::STATUS => $this->status($input, $context),
            default => ToolOutcome::error(\sprintf('Unknown tool: %s', $tool)),
        };
    }

    /** @param array<string, mixed> $input */
    private function list(array $input, ToolContext $context): ToolOutcome
    {
        $limit = $context->clampLimit($input['limit'] ?? null, 5, self::MAX_ORDERS);
        $orders = $this->orders->recent($limit);
        $this->remember($context->state, ...$orders);

        return new ToolOutcome($context->fenced([
            'orders' => array_map(static fn (Order $o): array => $o->toArray(), $orders),
            'order_count' => \count($orders),
        ]));
    }

    /** @param array<string, mixed> $input */
    private function status(array $input, ToolContext $context): ToolOutcome
    {
        $orderId = trim(Scalar::string($input['order_id'] ?? null));
        $order = $this->orders->find($orderId);
        if (null === $order) {
            return ToolOutcome::error(\sprintf('No order with id %s.', $orderId));
        }
        $this->remember($context->state, $order);

        return new ToolOutcome($context->fenced($order->toArray()));
    }

    private function remember(TurnState $state, Order ...$orders): void
    {
        foreach ($orders as $order) {
            $state->remember(new SeenRecord($order->orderId, ShopProvenance::KIND_ORDER, $order->toArray()));
            foreach ($order->lines as $line) {
                ShopProvenance::remember($state, new Product(
                    productId: $line->productId,
                    title: $line->title,
                    price: $line->unitPrice,
                    currency: $order->currency,
                    optionValues: $line->optionValues,
                    variantOf: $line->variantOf,
                ));
            }
        }
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validateStatus(array $input): array
    {
        return [
            'order_id' => PayloadGuard::text($input['order_id'] ?? null, 64, 'order_id'),
            'summary' => PayloadGuard::text($input['summary'] ?? null, 300, 'summary'),
            'next_step' => PayloadGuard::optionalText($input['next_step'] ?? null, 200),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichStatus(array $payload, EnrichmentContext $context): array
    {
        $orderId = Scalar::string($payload['order_id'] ?? null);
        $record = $context->tools->state->seen($orderId);
        if (null === $record || ShopProvenance::KIND_ORDER !== $record->kind) {
            throw new PresentationRefusedException(\sprintf('order %s was not returned by get_orders or get_order_status in this session; read it first, then call %s again.', $orderId, self::PRESENT), ProvenanceGate::NAME);
        }

        return array_filter([
            'order' => $record->data,
            'summary' => $payload['summary'],
            'next_step' => $payload['next_step'],
        ], static fn (mixed $v): bool => null !== $v);
    }
}
