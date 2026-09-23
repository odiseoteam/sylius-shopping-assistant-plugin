<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Host\TurnHook;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CartOperator;

/**
 * The PHP session is written when the response starts, so a cart created mid-stream would not
 * stay linked to the guest. The cart is saved before each turn.
 */
final class CartTurnHook implements TurnHook
{
    public function __construct(private readonly CartOperator $cart)
    {
    }

    public function beforeTurn(SessionContext $session): void
    {
        $this->cart->ensureCart();
    }
}
