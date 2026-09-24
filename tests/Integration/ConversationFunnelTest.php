<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\OrderCheckoutStates;

/** The stage is read from the linked order, so it follows the order without being updated. */
final class ConversationFunnelTest extends IntegrationTestCase
{
    public function testTheStageFollowsTheOrderFromCartToPlacedToCancelled(): void
    {
        $sessionId = $this->addToCart('Ethereal_Drift_T_Shirt');
        self::assertSame(ConversationStage::Carted, $this->conversation($sessionId)->getStage());

        $this->updateOrder($sessionId, static function (OrderInterface $order): void {
            $order->setCheckoutState(OrderCheckoutStates::STATE_COMPLETED);
            $order->setState(OrderInterface::STATE_NEW);
        });
        self::assertSame(ConversationStage::Ordered, $this->conversation($sessionId)->getStage());

        $this->updateOrder($sessionId, static function (OrderInterface $order): void {
            $order->setState(OrderInterface::STATE_CANCELLED);
        });
        self::assertNotSame(ConversationStage::Ordered, $this->conversation($sessionId)->getStage(), 'A cancelled order is not a sale.');
    }

    private function addToCart(string $productCode): string
    {
        $variant = $this->variantOf($productCode);
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => $productCode], 'tu-1'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-2'),
            FakeProvider::text('Added.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Add it');

        return $sessionId;
    }

    /** @param callable(OrderInterface): void $change */
    private function updateOrder(string $sessionId, callable $change): void
    {
        $order = $this->conversation($sessionId)->getOrder();
        self::assertInstanceOf(OrderInterface::class, $order);
        $change($order);
        $this->entityManager()->flush();
    }
}
