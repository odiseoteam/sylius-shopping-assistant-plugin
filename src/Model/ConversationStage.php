<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversationInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;
use Sylius\Component\Order\Model\OrderInterface as BaseOrderInterface;

/**
 * Where a conversation stands in the funnel. Not a column: it is read from the orders holding
 * lines the agent put units into, and from the cart it last touched, so a payment or a
 * cancellation moves it with nothing to update.
 *
 * An order counts once it is placed and not cancelled: as a sale when its payment went through
 * or was authorized, as awaiting payment while Sylius says so. With several orders, the furthest
 * one wins.
 */
enum ConversationStage: string
{
    case Browsing = 'browsing';
    case Carted = 'carted';
    case AwaitingPayment = 'awaiting_payment';
    case Ordered = 'ordered';

    public const SOLD_PAYMENT_STATES = [
        OrderPaymentStates::STATE_PAID,
        OrderPaymentStates::STATE_AUTHORIZED,
        OrderPaymentStates::STATE_PARTIALLY_AUTHORIZED,
        OrderPaymentStates::STATE_PARTIALLY_PAID,
        OrderPaymentStates::STATE_PARTIALLY_REFUNDED,
    ];

    public const AWAITING_PAYMENT_STATES = [OrderPaymentStates::STATE_AWAITING_PAYMENT];

    /** No sale: never placed, or its money did not stay. Listed so every Sylius state is classified. */
    public const UNSOLD_PAYMENT_STATES = [
        OrderPaymentStates::STATE_CART,
        OrderPaymentStates::STATE_CANCELLED,
        OrderPaymentStates::STATE_REFUNDED,
    ];

    public static function of(AgentConversationInterface $conversation): self
    {
        $stage = null === $conversation->getOrder() ? self::Browsing : self::Carted;
        foreach ($conversation->getAttributedItems() as $item) {
            $line = self::ofOrder($item->getOrderItem()?->getOrder());
            if ($line->rank() > $stage->rank()) {
                $stage = $line;
            }
        }

        return $stage;
    }

    /** The stage a line in this order gives its conversation. */
    public static function ofOrder(?BaseOrderInterface $order): self
    {
        if (!$order instanceof OrderInterface ||
            OrderCheckoutStates::STATE_COMPLETED !== $order->getCheckoutState() ||
            OrderInterface::STATE_CANCELLED === $order->getState()) {
            return self::Carted;
        }

        return match (true) {
            \in_array($order->getPaymentState(), self::SOLD_PAYMENT_STATES, true) => self::Ordered,
            \in_array($order->getPaymentState(), self::AWAITING_PAYMENT_STATES, true) => self::AwaitingPayment,
            default => self::Carted,
        };
    }

    /**
     * The same rule in DQL, on the conversation alias, to filter the grid and count the funnel.
     * Each subquery gets its own aliases, so several stages fit in one query.
     *
     * @param string $itemClass the attributed line's entity class
     */
    public function condition(string $conversation, string $itemClass): string
    {
        $sold = $this->lines($conversation, $itemClass, 'sold', self::SOLD_PAYMENT_STATES);
        $awaiting = $this->lines($conversation, $itemClass, 'awaiting', self::AWAITING_PAYMENT_STATES);
        $any = $this->lines($conversation, $itemClass, 'any', null);

        return match ($this) {
            self::Browsing => \sprintf('%s.order IS NULL AND NOT %s', $conversation, $any),
            self::Carted => \sprintf('NOT %s AND NOT %s AND (%s.order IS NOT NULL OR %s)', $sold, $awaiting, $conversation, $any),
            self::AwaitingPayment => \sprintf('NOT %s AND %s', $sold, $awaiting),
            self::Ordered => $sold,
        };
    }

    /**
     * DQL for a placed, not cancelled order in one of $paymentStates.
     *
     * @param list<string> $paymentStates
     */
    public static function placedOrder(string $order, array $paymentStates): string
    {
        return \sprintf(
            "%1\$s.checkoutState = '%2\$s' AND %1\$s.state <> '%3\$s' AND %1\$s.paymentState IN (%4\$s)",
            $order,
            OrderCheckoutStates::STATE_COMPLETED,
            OrderInterface::STATE_CANCELLED,
            implode(', ', array_map(static fn (string $state): string => \sprintf("'%s'", $state), $paymentStates)),
        );
    }

    private function rank(): int
    {
        return match ($this) {
            self::Browsing => 0,
            self::Carted => 1,
            self::AwaitingPayment => 2,
            self::Ordered => 3,
        };
    }

    /**
     * EXISTS over the conversation's lines, in a placed order with one of $paymentStates if given.
     *
     * @param list<string>|null $paymentStates
     */
    private function lines(string $conversation, string $itemClass, string $role, ?array $paymentStates): string
    {
        $prefix = \sprintf('%s_%s_%s', $conversation, $this->value, $role);
        $dql = \sprintf('SELECT 1 FROM %s %s_a JOIN %2$s_a.orderItem %2$s_i JOIN %2$s_i.order %2$s_o WHERE %2$s_a.conversation = %s', $itemClass, $prefix, $conversation);
        if (null !== $paymentStates) {
            $dql .= ' AND ' . self::placedOrder($prefix . '_o', $paymentStates);
        }

        return \sprintf('EXISTS (%s)', $dql);
    }
}
