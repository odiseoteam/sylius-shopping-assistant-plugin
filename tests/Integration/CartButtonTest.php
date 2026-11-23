<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\OrderInterface;

/** The card's "Add" button: POST /agent/cart/add runs the model's gates and leaves a note. */
final class CartButtonTest extends IntegrationTestCase
{
    public function testAVariantTheConversationReadIsAddedAndNoted(): void
    {
        $sessionId = $this->readProduct('Ethereal_Drift_T_Shirt');
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');

        $response = $this->add($sessionId, (string) $variant->getCode());

        self::assertTrue($response['ok'] ?? false);
        $conversation = $this->conversation($sessionId);
        self::assertInstanceOf(OrderInterface::class, $conversation->getOrder());
        self::assertSame(1, $conversation->getOrder()->getTotalQuantity());
        self::assertNotSame([], $conversation->getPendingAppEvents(), 'The next turn learns about the add.');
        self::assertSame(1, $this->attributed($sessionId)[(string) $variant->getCode()]->getUnits(), 'the card\'s add is the agent\'s');
    }

    public function testAProductTheConversationNeverSawIsRefused(): void
    {
        $sessionId = $this->readProduct('Ethereal_Drift_T_Shirt');
        $variant = $this->variantOf('Quantum_Pulse_T_Shirt');

        self::assertSame('not_in_conversation', $this->add($sessionId, (string) $variant->getCode(), 400)['code'] ?? null);
        self::assertNull($this->conversation($sessionId)->getOrder());
    }

    public function testAProductWithOptionsLeftToChooseIsRefused(): void
    {
        $sessionId = $this->readProduct('Ethereal_Drift_T_Shirt');

        self::assertSame('choose_options', $this->add($sessionId, 'Ethereal_Drift_T_Shirt', 400)['code'] ?? null);
    }

    public function testARequestWithoutAProductIsRefused(): void
    {
        self::assertSame('missing_product', $this->add($this->startSession(), '', 400)['code'] ?? null);
    }

    private function readProduct(string $code): string
    {
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => $code], 'tu-1'),
            FakeProvider::text('Here it is.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Show me ' . $code);

        return $sessionId;
    }

    /** @return array<string, mixed> */
    private function add(string $sessionId, string $productId, int $status = 200): array
    {
        $this->client->request('POST', '/agent/cart/add', server: [
            'HTTP_X_SESSION_ID' => $sessionId,
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['product_id' => $productId, 'quantity' => 1], \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame($status);

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $body;
    }
}
