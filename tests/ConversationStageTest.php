<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Tests;

use Odiseo\SyliusShoppingAssistantPlugin\Entity\AgentConversation;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\OrderCheckoutStates;

/** El embudo sale del pedido atado, no de una columna que alguien tenga que mantener. */
final class ConversationStageTest extends TestCase
{
    public function testSinPedidoEstaNavegando(): void
    {
        self::assertSame(ConversationStage::Browsing, ConversationStage::of(new AgentConversation()));
    }

    public function testConCarritoSinCompletarEstaEnCarrito(): void
    {
        self::assertSame(ConversationStage::Carted, ConversationStage::of($this->conversationWith(OrderCheckoutStates::STATE_CART)));
    }

    public function testConPedidoPuestoVendio(): void
    {
        self::assertSame(ConversationStage::Ordered, ConversationStage::of($this->conversationWith(OrderCheckoutStates::STATE_COMPLETED)));
    }

    /** Un pedido cancelado deja de contar sin que nadie actualice nada: la etapa se relee. */
    public function testUnPedidoQueVuelveAtrasDejaDeContarComoVenta(): void
    {
        $conversation = $this->conversationWith(OrderCheckoutStates::STATE_COMPLETED);
        self::assertSame(ConversationStage::Ordered, ConversationStage::of($conversation));

        $conversation->getOrder()?->setCheckoutState(OrderCheckoutStates::STATE_CART);

        self::assertSame(ConversationStage::Carted, ConversationStage::of($conversation));
    }

    public function testLaCondicionDqlRespetaLaMismaRegla(): void
    {
        self::assertSame('o.id IS NULL', ConversationStage::Browsing->condition('o'));
        self::assertSame("o.id IS NOT NULL AND o.checkoutState <> 'completed'", ConversationStage::Carted->condition('o'));
        self::assertSame("o.checkoutState = 'completed'", ConversationStage::Ordered->condition('o'));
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
