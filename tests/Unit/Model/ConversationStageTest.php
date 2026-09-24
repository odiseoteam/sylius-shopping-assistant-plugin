<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/** The funnel stage comes from the linked order, not a column someone has to maintain. */
final class ConversationStageTest extends TestCase
{
    public function testWithoutAnOrderItIsBrowsing(): void
    {
        self::assertSame(ConversationStage::Browsing, ConversationStage::of(new AgentConversation()));
    }

    public function testWithAnUnfinishedCartItIsInCart(): void
    {
        self::assertSame(ConversationStage::Carted, ConversationStage::of($this->conversationWith(OrderCheckoutStates::STATE_CART)));
    }

    public function testWithAPlacedOrderItOrdered(): void
    {
        self::assertSame(ConversationStage::Ordered, ConversationStage::of($this->conversationWith(OrderCheckoutStates::STATE_COMPLETED)));
    }

    /** A cancelled order stops counting with nothing to update: the stage is re-read. */
    public function testAnOrderThatGoesBackStopsCountingAsASale(): void
    {
        $conversation = $this->conversationWith(OrderCheckoutStates::STATE_COMPLETED);
        self::assertSame(ConversationStage::Ordered, ConversationStage::of($conversation));

        $conversation->getOrder()?->setCheckoutState(OrderCheckoutStates::STATE_CART);

        self::assertSame(ConversationStage::Carted, ConversationStage::of($conversation));
    }

    public function testACancelledOrderIsNoLongerASale(): void
    {
        $conversation = $this->conversationWith(OrderCheckoutStates::STATE_COMPLETED);
        $conversation->getOrder()?->setState(OrderInterface::STATE_CANCELLED);

        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    public function testTheDqlConditionFollowsTheSameRule(): void
    {
        self::assertSame('o.id IS NULL', ConversationStage::Browsing->condition('o'));
        self::assertSame("o.id IS NOT NULL AND (o.checkoutState <> 'completed' OR o.state = 'cancelled')", ConversationStage::Carted->condition('o'));
        self::assertSame("o.checkoutState = 'completed' AND o.state <> 'cancelled'", ConversationStage::Ordered->condition('o'));
    }

    private function conversationWith(string $checkoutState): AgentConversation
    {
        $order = new Order();
        $order->setCheckoutState($checkoutState);

        $conversation = new AgentConversation();
        $conversation->setOrder($order);

        return $conversation;
    }
}
