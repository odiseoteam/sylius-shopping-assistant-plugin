<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/**
 * Where a conversation stands in the funnel. Not a column: it is read from the linked order, so
 * a cancelled order stops counting as a sale with nothing to update.
 *
 * "Ordered" means the order was placed (`checkout_state = completed`), not paid.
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

    /** The same rule in DQL, to filter the grid on the joined order. */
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
