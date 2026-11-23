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
use Odiseo\AiConversationalAgentBundle\Fencing\Sanitizer;
use Odiseo\AiConversationalAgentBundle\Gate\ProvenanceGate;
use Odiseo\AiConversationalAgentBundle\Presentation\ChipMode;
use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\AiConversationalAgentBundle\Streaming\AgentEvent;
use Odiseo\AiConversationalAgentBundle\Streaming\ToolOutcome;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\Exception\UnavailableException;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;
use Odiseo\SyliusShoppingAssistantPlugin\Order\OrderAttributorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;

/**
 * Cart writes, each behind its gates: only ids a tool returned this session (or lines already
 * in the cart), no product with unchosen options, and a per-line quantity cap.
 *
 * `checkout` neither places an order nor charges: it shows the cart and a link to the shop's
 * checkout, where the customer confirms.
 */
final class CartCapability implements ScopedCapabilityInterface, DomainErrorMapperInterface
{
    public const GET = 'get_cart';

    public const ADD = 'add_to_cart';

    public const UPDATE = 'update_cart_item';

    public const REMOVE = 'remove_from_cart';

    public const CHECKOUT = 'checkout';

    public const OPTIONS_GATE = 'options';

    public function __construct(
        private readonly CartOperatorInterface $cart,
        private readonly ShoppingAssistantConfig $config,
        private readonly OrderAttributorInterface $attributor,
    ) {
    }

    public function name(): string
    {
        return 'cart';
    }

    public function scopeArea(): ScopeArea
    {
        return new ScopeArea('planning', 30);
    }

    public function tools(): array
    {
        $productId = static fn (string $role): array => ['type' => 'string', 'description' => $role];

        return [
            new ToolSpec(
                self::GET,
                'Current cart contents with quantities and totals.',
                ['type' => 'object', 'properties' => [], 'additionalProperties' => false],
            ),
            new ToolSpec(
                self::ADD,
                'Add a product, or the chosen variant of a product with options, by a product_id a catalog or order tool returned this session; quantity defaults to 1. If the result says the item is unavailable, say so and offer an alternative; add that only once the customer chooses it.',
                [
                    'type' => 'object',
                    'properties' => [
                        'product_id' => $productId('product_id returned by a tool this session.'),
                        'quantity' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Units to add; omit for one.'],
                    ],
                    'required' => ['product_id'],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::UPDATE,
                'Set the quantity of an item that is already in the cart.',
                [
                    'type' => 'object',
                    'properties' => [
                        'product_id' => $productId('product_id of a line already in the cart.'),
                        'quantity' => ['type' => 'integer', 'minimum' => 1, 'description' => 'New quantity for the line.'],
                    ],
                    'required' => ['product_id', 'quantity'],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::REMOVE,
                'Remove an item from the cart.',
                [
                    'type' => 'object',
                    'properties' => ['product_id' => $productId('product_id of the line to remove.')],
                    'required' => ['product_id'],
                    'additionalProperties' => false,
                ],
            ),
            new ToolSpec(
                self::CHECKOUT,
                'Show the current cart as a summary card, or stage it as the order summary the customer confirms in the store; it places no order and charges nothing. Use it when the customer asks to see the cart (intent review) or to check out (intent checkout).',
                [
                    'type' => 'object',
                    'properties' => [
                        'intent' => ['type' => 'string', 'enum' => ['review', 'checkout'], 'description' => 'review when the customer only wants to see the cart; checkout when they are ready to pay. checkout when omitted.'],
                        'note' => ['type' => 'string', 'maxLength' => 300, 'description' => 'Anything the customer should check before confirming.'],
                        'fulfillment_method' => ['type' => 'string', 'enum' => ['delivery', 'pickup', 'shipping'], 'description' => 'Method the customer chose, when they chose one.'],
                    ],
                    'additionalProperties' => false,
                ],
                wantsStatusLine: false,
            ),
        ];
    }

    public function promptFragments(): array
    {
        return [
            new PromptFragment(
                PromptSection::HowYouWork,
                '- When the customer tells you to add, remove, buy, or stage something, that is the authorization: do it this turn, then confirm. Settle anything still open with the option you recommended and say so. When they name something you have not shown, search now, add the best match, and say which one went in. Report a trade-off beside the completed write; do not turn it into a question. A change to a plan or shortlist you presented ("swap the second one, keep the rest") edits the plan and touches nothing in the cart; a cart write takes an add or a buy in the same message.',
                priority: 20,
            ),
            new PromptFragment(
                PromptSection::HowYouWork,
                '- Confirm an add or a save after the tool call succeeds, never before; a staged checkout is confirmed by its summary card, so put what to check in its note.',
                priority: 21,
            ),
            new PromptFragment(
                PromptSection::Tools,
                '- A cart tool changes exactly what the customer asked to change, quantity included; do not add an extra, an add-on, or a warranty they did not ask for. When they point at an item indirectly ("the one you recommended"), take it from the items you presented; when two presented items fit equally, ask once, with the two as chips.',
                priority: 20,
            ),
            new PromptFragment(
                PromptSection::Tools,
                '- After a write, one sentence says what changed and what the cart now comes to. When the customer asks to see the cart, show it with checkout (intent review) instead of listing the lines in text.',
                priority: 21,
            ),
            new PromptFragment(
                PromptSection::Tools,
                '- checkout stages a summary the customer confirms in the store; it places no order and charges nothing, and your text must not suggest otherwise. Once they ask for it, finish the staging this turn: add anything they settled on that never reached the cart, point out anything in the cart the conversation does not account for (a duplicate line, an unexplained quantity), and answer a delivery or pickup question from get_fulfillment_options, giving no date or cost it did not return.',
                priority: 22,
            ),
        ];
    }

    public function groundingRules(): array
    {
        return [];
    }

    public function components(): array
    {
        return [new PresentationComponent(self::CHECKOUT, 'checkout', $this->validateCheckout(...), $this->enrichCheckout(...), chips: ChipMode::RequiredField, chipNote: $this->config->chipNote('checkout'))];
    }

    public function mapError(\Throwable $error, ExecutorWording $wording): ?ToolOutcome
    {
        if ($error instanceof UnavailableException) {
            $detail = Sanitizer::label($error->getMessage(), 200);

            return ToolOutcome::error(\sprintf(
                'Nothing was added: %s. Tell the customer, offer what the message names as available, and add that only once they choose it.',
                '' === $detail ? 'unavailable' : $detail,
            ));
        }

        return null;
    }

    public function execute(string $tool, array $input, ToolContext $context): ToolOutcome
    {
        $productId = trim(Scalar::string($input['product_id'] ?? null));
        $quantity = max(1, Scalar::int($input['quantity'] ?? null, 1));

        return match ($tool) {
            self::GET => new ToolOutcome($context->fenced($this->cart->cart()->toArray())),
            self::ADD => $this->add($productId, $quantity, $context),
            self::UPDATE => $this->update($productId, $quantity, $context),
            self::REMOVE => $this->remove($productId, $context),
            default => ToolOutcome::error(\sprintf('Unknown tool: %s', $tool)),
        };
    }

    private function add(string $productId, int $requested, ToolContext $context): ToolOutcome
    {
        $held = ProvenanceGate::check($context->state, $productId, ShopProvenance::RESOLVE_HINT) ?? $this->checkOptions($context, $productId);
        if (null !== $held) {
            return $held;
        }

        $current = $this->cart->cart();
        $existing = $current->line($productId);
        if (null === $existing && \count($current->lines) >= $this->config->maxCartLines) {
            return ToolOutcome::error('The cart is full.');
        }

        $max = $this->config->maxQuantityPerItem;
        $allowed = min($requested, max(0, $max - (null !== $existing ? $existing->quantity : 0)));
        if ($allowed <= 0) {
            return ToolOutcome::error(\sprintf('This item is already at the per-item limit of %d.', $max));
        }

        $cart = $this->cart->add($productId, $allowed);

        // The write that makes a sale. The card's "Add" button comes through here too.
        $this->attribute($context, $cart, $productId, $allowed);

        $capped = $allowed < $requested ? \sprintf(' (capped at the per-item limit of %d)', $max) : '';

        // Only the id is echoed: titles are catalog text and belong inside the fence.
        return $this->written(\sprintf('Added %s x%d%s. Cart now has %s.', $productId, $allowed, $capped, $cart->summary()), $cart, $cart->line($productId)?->added($allowed));
    }

    private function update(string $productId, int $requested, ToolContext $context): ToolOutcome
    {
        $held = $this->checkProvenanceOrCart($context, $productId);
        if (null !== $held) {
            return $held;
        }

        $max = $this->config->maxQuantityPerItem;
        $applied = min($requested, $max);
        $before = $this->cart->cart()->line($productId)->quantity ?? 0;
        $cart = $this->cart->updateQuantity($productId, $applied);

        // Only a raise is credited; a lower quantity is read as fewer credited units.
        $raised = ($cart->line($productId)->quantity ?? 0) - $before;
        if ($raised > 0) {
            $this->attribute($context, $cart, $productId, $raised);
        }
        $capped = $applied < $requested ? \sprintf(' (capped at the per-item limit of %d)', $max) : '';

        return $this->written(\sprintf('Updated quantity%s. Cart now has %s.', $capped, $cart->summary()), $cart);
    }

    private function remove(string $productId, ToolContext $context): ToolOutcome
    {
        $held = $this->checkProvenanceOrCart($context, $productId);
        if (null !== $held) {
            return $held;
        }

        $cart = $this->cart->remove($productId);

        return $this->written(\sprintf('Removed. Cart now has %s.', $cart->summary()), $cart);
    }

    private function attribute(ToolContext $context, Cart $cart, string $productId, int $units): void
    {
        $sessionId = $context->session->sessionId;
        $this->attributor->attributeCart($sessionId);

        $variantCode = $cart->line($productId)?->variantCode;
        if (null !== $variantCode) {
            $this->attributor->attributeItem($sessionId, $variantCode, $units);
        }
    }

    /** A product with unchosen options can't be added; the cart takes one of its variants. */
    private function checkOptions(ToolContext $context, string $productId): ?ToolOutcome
    {
        $product = ShopProvenance::product($context->state, $productId);
        if (null === $product || !$product->hasOptions()) {
            return null;
        }

        $names = $context->sanitize(implode(', ', array_keys($product->options)), 60);

        return ToolOutcome::held(self::OPTIONS_GATE, \sprintf(
            'product_id %s has options still to choose (%s), so the cart takes one of its variants. Settle each option from what the customer said or the customer\'s profile, ask once with the values as chips when one is still open, then add the matching variant\'s product_id from the variants %s returns for this id.',
            $productId,
            $names,
            CatalogCapability::DETAILS,
        ));
    }

    /** Update and remove also accept a line already in the cart, even from before the session. */
    private function checkProvenanceOrCart(ToolContext $context, string $productId): ?ToolOutcome
    {
        if (ShopProvenance::hasSeenProduct($context->state, $productId) || null !== $this->cart->cart()->line($productId)) {
            return null;
        }

        return ProvenanceGate::check($context->state, $productId, ShopProvenance::RESOLVE_HINT);
    }

    /** @param array<string, mixed>|null $added */
    private function written(string $text, Cart $cart, ?array $added = null): ToolOutcome
    {
        return new ToolOutcome($text, [AgentEvent::stateUpdate('cart', $cart->toArray() + (null === $added ? [] : ['added' => $added]))]);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function validateCheckout(array $input): array
    {
        $method = $input['fulfillment_method'] ?? null;

        return [
            'intent' => 'review' === ($input['intent'] ?? null) ? 'review' : 'checkout',
            'note' => PayloadGuard::optionalText($input['note'] ?? null, 300),
            'fulfillment_method' => \in_array($method, ['delivery', 'pickup', 'shipping'], true) ? $method : null,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function enrichCheckout(array $payload, EnrichmentContext $context): array
    {
        $cart = $this->cart->cart();
        if ([] === $cart->lines) {
            $context->note('The cart is empty, so the checkout card shows nothing to confirm; add the items first.');
        }

        // The host sets the URL; it is never a tool argument and never reaches the model.
        return array_filter([
            'intent' => $payload['intent'],
            'cart' => $cart->toArray(),
            'note' => $payload['note'],
            'fulfillment_method' => $payload['fulfillment_method'],
            'checkout_url' => $this->cart->checkoutUrl(),
        ], static fn (mixed $v): bool => null !== $v);
    }
}
