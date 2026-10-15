<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Prompt;

use Odiseo\AiConversationalAgentBundle\Agent\ContextProviderInterface;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Cart\CartOperatorInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Context\ShopperContextInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;

/**
 * What the shop tells the model on each request: who the customer is, what is in the cart,
 * which page they are on and which ids the conversation has seen. It sits after the cache
 * breakpoint, so it stays small.
 */
final class ShopContextProvider implements ContextProviderInterface
{
    public function __construct(
        private readonly ShopperContextInterface $shopper,
        private readonly CartOperatorInterface $cart,
    ) {
    }

    public function contextPayload(SessionContext $session, TurnState $state): array
    {
        $payload = ['customer' => $this->shopper->profile()];

        $cart = $this->cart->cart();
        $payload['cart'] = [
            'item_count' => $cart->itemCount(),
            'total' => $cart->total,
            'currency' => $cart->currency,
            'items' => array_map(static fn (CartLine $line): array => array_filter([
                'product_id' => $line->productId,
                'title' => $line->title,
                'quantity' => $line->quantity,
                'option_values' => [] !== $line->optionValues ? $line->optionValues : null,
            ], static fn (mixed $v): bool => null !== $v), $cart->lines),
        ];

        if ([] !== $session->surface) {
            $payload['current_page'] = $session->surface;
        }

        // Ids already read, so the model reuses them instead of searching again.
        $seen = $state->seenIds();
        if ([] !== $seen) {
            $payload['products_seen'] = \array_slice($seen, -20);
        }

        return $payload;
    }
}
