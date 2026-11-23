<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentOrderItem;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItem;
use Sylius\Component\Core\OrderCheckoutStates;
use Sylius\Component\Core\OrderPaymentStates;

final class ConversationStageTest extends TestCase
{
    public function testWithoutACartOrLinesItIsBrowsing(): void
    {
        self::assertSame(ConversationStage::Browsing, (new AgentConversation())->getStage());
    }

    public function testALinkedCartIsInCart(): void
    {
        $conversation = new AgentConversation();
        $conversation->setOrder(new Order());

        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    public function testALineInACartNotPlacedIsInCart(): void
    {
        $conversation = new AgentConversation();
        $this->attribute($conversation, new Order());

        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    /** @return iterable<string, array{string, ConversationStage}> */
    public static function paymentStates(): iterable
    {
        foreach (ConversationStage::SOLD_PAYMENT_STATES as $state) {
            yield $state => [$state, ConversationStage::Ordered];
        }
        foreach (ConversationStage::AWAITING_PAYMENT_STATES as $state) {
            yield $state => [$state, ConversationStage::AwaitingPayment];
        }
        foreach (ConversationStage::UNSOLD_PAYMENT_STATES as $state) {
            yield $state => [$state, ConversationStage::Carted];
        }
    }

    #[DataProvider('paymentStates')]
    public function testAPlacedOrderTakesItsStageFromThePayment(string $paymentState, ConversationStage $expected): void
    {
        $conversation = new AgentConversation();
        $this->attribute($conversation, $this->placed($paymentState));

        self::assertSame($expected, $conversation->getStage());
    }

    public function testEverySyliusPaymentStateIsClassifiedOnce(): void
    {
        $classified = [...ConversationStage::SOLD_PAYMENT_STATES, ...ConversationStage::AWAITING_PAYMENT_STATES, ...ConversationStage::UNSOLD_PAYMENT_STATES];
        $states = array_values((new \ReflectionClass(OrderPaymentStates::class))->getConstants());

        sort($classified);
        sort($states);
        self::assertSame($states, $classified, 'a new payment state has to be placed in one of the lists');
    }

    public function testACancelledOrderIsNotASaleEvenIfPaid(): void
    {
        $conversation = new AgentConversation();
        $order = $this->placed(OrderPaymentStates::STATE_PAID);
        $order->setState(OrderInterface::STATE_CANCELLED);
        $this->attribute($conversation, $order);

        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    public function testAnOrderNotPlacedIsNotASaleEvenIfMarkedPaid(): void
    {
        $conversation = new AgentConversation();
        $order = $this->placed(OrderPaymentStates::STATE_PAID);
        $order->setCheckoutState(OrderCheckoutStates::STATE_PAYMENT_SELECTED);
        $this->attribute($conversation, $order);

        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    public function testTheFurthestOrderWins(): void
    {
        $conversation = new AgentConversation();
        $this->attribute($conversation, $this->placed(OrderPaymentStates::STATE_AWAITING_PAYMENT));
        $this->attribute($conversation, $this->placed(OrderPaymentStates::STATE_PAID));
        $this->attribute($conversation, new Order());

        self::assertSame(ConversationStage::Ordered, $conversation->getStage());
    }

    /** The case that moved the stage back: an unpaid order, then the agent fills a new cart. */
    public function testANewCartDoesNotHideAnOrderAwaitingPayment(): void
    {
        $conversation = new AgentConversation();
        $order = $this->placed(OrderPaymentStates::STATE_AWAITING_PAYMENT);
        $this->attribute($conversation, $order);
        $cart = new Order();
        $conversation->setOrder($cart);
        $this->attribute($conversation, $cart);

        self::assertSame(ConversationStage::AwaitingPayment, $conversation->getStage());

        $order->setPaymentState(OrderPaymentStates::STATE_PAID);
        self::assertSame(ConversationStage::Ordered, $conversation->getStage(), 'the stage is re-read, nothing stored');

        $order->setState(OrderInterface::STATE_CANCELLED);
        self::assertSame(ConversationStage::Carted, $conversation->getStage());
    }

    public function testThePlacedOrdersAndTheirNumbers(): void
    {
        $conversation = new AgentConversation();
        $first = $this->placed(OrderPaymentStates::STATE_AWAITING_PAYMENT, '000001', '-2 days');
        $second = $this->placed(OrderPaymentStates::STATE_PAID, '000002', '-1 day');
        $this->attribute($conversation, $second);
        $this->attribute($conversation, $first);
        $this->attribute($conversation, $first);
        $this->attribute($conversation, new Order());

        self::assertSame([$first, $second], $conversation->getPlacedOrders());
        self::assertSame(['000001', '000002'], $conversation->getOrderNumbers());
    }

    public function testEachStageConditionHasItsOwnAliases(): void
    {
        $dql = implode(' AND ', array_map(
            static fn (ConversationStage $stage): string => $stage->condition('s', AgentOrderItem::class),
            ConversationStage::cases(),
        ));

        preg_match_all('/(?:FROM \S+|JOIN \S+) (\w+)/', $dql, $matches);
        self::assertNotEmpty($matches[1]);
        self::assertSame($matches[1], array_values(array_unique($matches[1])), 'one query can hold every stage');
    }

    public function testTheDqlConditionsNameTheSameStates(): void
    {
        $ordered = ConversationStage::Ordered->condition('s', AgentOrderItem::class);
        foreach (ConversationStage::SOLD_PAYMENT_STATES as $state) {
            self::assertStringContainsString(\sprintf("'%s'", $state), $ordered);
        }
        self::assertStringNotContainsString("'awaiting_payment'", $ordered);
        self::assertStringContainsString("'awaiting_payment'", ConversationStage::AwaitingPayment->condition('s', AgentOrderItem::class));
        self::assertStringStartsWith('s.order IS NULL AND NOT EXISTS', ConversationStage::Browsing->condition('s', AgentOrderItem::class));
    }

    private function placed(string $paymentState, ?string $number = null, string $completedAt = 'now'): Order
    {
        $order = new Order();
        $order->setCheckoutState(OrderCheckoutStates::STATE_COMPLETED);
        $order->setState(OrderInterface::STATE_NEW);
        $order->setPaymentState($paymentState);
        $order->setNumber($number);
        $order->setCheckoutCompletedAt(new \DateTime($completedAt));

        return $order;
    }

    private function attribute(AgentConversation $conversation, Order $order): void
    {
        $item = new OrderItem();
        $order->addItem($item);

        $attributed = new AgentOrderItem();
        $attributed->setConversation($conversation);
        $attributed->setOrderItem($item);
        $attributed->setUnits(1);
        $conversation->getAttributedItems()->add($attributed);
    }
}
