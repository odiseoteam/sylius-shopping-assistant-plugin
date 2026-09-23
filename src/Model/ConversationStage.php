<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/**
 * En qué punto del embudo quedó una conversación. No es una columna: se lee del pedido atado,
 * así que un pedido cancelado deja de contar como venta sin que nadie tenga que acordarse de
 * actualizar nada.
 *
 * "Vendió" es el pedido puesto (`checkout_state = completed`), no el pedido cobrado: el cobro
 * es otro número, no otra definición de lo mismo.
 */
enum ConversationStage: string
{
    case Browsing = 'browsing';
    case Carted = 'carted';
    case Ordered = 'ordered';

    public static function of(AgentConversationInterface $conversation): self
    {
        $order = $conversation->getOrder();
        if (null === $order) {
            return self::Browsing;
        }

        return OrderCheckoutStates::STATE_COMPLETED === $order->getCheckoutState() ? self::Ordered : self::Carted;
    }

    /** La misma regla en DQL, para filtrar la grilla sobre el pedido ya unido. */
    public function condition(string $orderAlias): string
    {
        $completed = OrderCheckoutStates::STATE_COMPLETED;

        return match ($this) {
            self::Browsing => \sprintf('%s.id IS NULL', $orderAlias),
            self::Carted => \sprintf("%1\$s.id IS NOT NULL AND %1\$s.checkoutState <> '%2\$s'", $orderAlias, $completed),
            self::Ordered => \sprintf("%s.checkoutState = '%s'", $orderAlias, $completed),
        };
    }
}
