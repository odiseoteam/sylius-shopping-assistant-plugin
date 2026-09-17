<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\AiConversationalAgentBundle\Host\TurnHook;
use Odiseo\AiConversationalAgentBundle\Session\SessionContext;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CartOperator;

/**
 * La sesión PHP se guarda al emitir la respuesta: un carrito creado durante el stream no
 * quedaría asociado al invitado, así que se persiste antes de cada turno.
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
