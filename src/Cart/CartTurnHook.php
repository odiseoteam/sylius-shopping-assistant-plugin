<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Cart;

use Odiseo\AiConversationalAgentBundle\Host\TurnHookInterface;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;

/**
 * The PHP session is written when the response starts, so a cart created mid-stream would not
 * stay linked to the guest. The cart is saved before each turn.
 */
final class CartTurnHook implements TurnHookInterface
{
    public function __construct(private readonly CartOperatorInterface $cart)
    {
    }

    public function beforeTurn(SessionContext $session): void
    {
        $this->cart->ensureCart();
    }
}
