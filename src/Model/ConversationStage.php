<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/**
 * Where a conversation stands in the funnel. Not a column: it is read from the linked order, so
 * a cancelled order stops counting as a sale with nothing to update.
 *
 * "Ordered" means the order was placed (`checkout_state = completed`) and not cancelled, not paid.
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

        $placed = OrderCheckoutStates::STATE_COMPLETED === $order->getCheckoutState() &&
            OrderInterface::STATE_CANCELLED !== $order->getState();

        return $placed ? self::Ordered : self::Carted;
    }

    /** The same rule in DQL, to filter the grid on the joined order. */
    public function condition(string $orderAlias): string
    {
        $completed = OrderCheckoutStates::STATE_COMPLETED;
        $cancelled = OrderInterface::STATE_CANCELLED;

        return match ($this) {
            self::Browsing => \sprintf('%s.id IS NULL', $orderAlias),
            self::Carted => \sprintf("%1\$s.id IS NOT NULL AND (%1\$s.checkoutState <> '%2\$s' OR %1\$s.state = '%3\$s')", $orderAlias, $completed, $cancelled),
            self::Ordered => \sprintf("%1\$s.checkoutState = '%2\$s' AND %1\$s.state <> '%3\$s'", $orderAlias, $completed, $cancelled),
        };
    }
}
