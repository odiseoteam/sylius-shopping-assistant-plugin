<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Prompt;

use Odiseo\AiConversationalAgentBundle\Agent\ContextProvider;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CartOperator;
use Odiseo\SyliusShoppingAssistantPlugin\Port\ShopperContext;

/**
 * Lo que la tienda pone frente al modelo en cada request: quién es el cliente, qué tiene en
 * el carrito, en qué página está y qué ids ya vio la conversación. Va detrás del breakpoint
 * de cache, así que se mantiene chico.
 */
final class ShopContextProvider implements ContextProvider
{
    public function __construct(
        private readonly ShopperContext $shopper,
        private readonly CartOperator $cart,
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

        // Los ids ya leídos, para que el modelo los reutilice en vez de volver a buscar.
        $seen = $state->seenIds();
        if ([] !== $seen) {
            $payload['products_seen'] = \array_slice($seen, -20);
        }

        return $payload;
    }
}
