<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ConversationStage;
use Sylius\Component\Core\Model\OrderInterface;

/** A whole turn through POST /agent/chat: the model's tool calls reach the real Sylius cart. */
final class ChatTurnTest extends IntegrationTestCase
{
    public function testASearchThenAnAddFillsTheSyliusCartAndLinksTheConversation(): void
    {
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->script(
            FakeProvider::toolCall('search_products', ['query' => 'ethereal t-shirt'], 'tu-1'),
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-2'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 2], 'tu-3'),
            FakeProvider::text('Added two to your cart.'),
        );

        $sessionId = $this->startSession();
        $events = $this->chat($sessionId, 'Add two Ethereal Drift t-shirts');

        $calls = array_column(self::ofType($events, 'tool_call'), 'tool');
        self::assertSame(['search_products', 'get_product_details', 'add_to_cart'], $calls);
        self::assertNotEmpty(self::ofType($events, 'turn_complete'));
        self::assertSame([], self::ofType($events, 'error'));

        $conversation = $this->conversation($sessionId);
        $order = $conversation->getOrder();
        self::assertInstanceOf(OrderInterface::class, $order, 'The first add links the cart.');
        self::assertSame(OrderInterface::STATE_CART, $order->getState());
        self::assertSame(2, $order->getTotalQuantity());
        self::assertSame(ConversationStage::Carted, $conversation->getStage());
        self::assertSame('FASHION_WEB', $conversation->getChannel()?->getCode());
        self::assertGreaterThan(1, \count($conversation->getState()), 'The turn itself was saved too.');
    }

    public function testASearchMatchesTheNameOfTheProductsCategory(): void
    {
        $this->script(
            FakeProvider::toolCall('search_products', ['query' => 'dress', 'filters' => ['category' => 'Dresses']], 'tu-1'),
            FakeProvider::text('Here are some dresses.'),
        );

        $this->chat($this->startSession(), 'Do you have dresses?');

        // No fixture dress says "dress" in its own text; its category does.
        $messages = $this->lastModelRequest()->messages ?? [];
        self::assertStringContainsString('Boho_Beach_Breeze', (string) json_encode($messages[\count($messages) - 1] ?? null));
    }

    public function testAProductNoToolReturnedIsHeldBeforeTheCart(): void
    {
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->script(
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-1'),
            FakeProvider::text('I need to look it up first.'),
        );

        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Add it');

        self::assertNull($this->conversation($sessionId)->getOrder());
    }

    public function testCheckoutShowsTheCartWithTheShopsCheckoutLink(): void
    {
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-2'),
            FakeProvider::toolCall('checkout', ['intent' => 'checkout'], 'tu-3'),
            FakeProvider::text('Here is your summary.'),
        );

        $events = $this->chat($this->startSession(), 'I want to buy it');

        $cards = array_values(array_filter(self::ofType($events, 'ui'), static fn (array $ui): bool => 'checkout' === ($ui['component'] ?? null)));
        self::assertCount(1, $cards);
        /** @var array{cart: array{items: list<mixed>}, checkout_url: string} $payload */
        $payload = $cards[0]['payload'];
        self::assertCount(1, $payload['cart']['items']);
        self::assertStringContainsString('/checkout', $payload['checkout_url']);
    }
}
