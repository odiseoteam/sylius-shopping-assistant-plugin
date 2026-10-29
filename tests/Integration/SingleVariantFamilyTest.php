<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;

/** A family with a single enabled variant has nothing to choose: it is effectively simple. */
final class SingleVariantFamilyTest extends IntegrationTestCase
{
    private const PRODUCT = 'Ethereal_Drift_T_Shirt';

    public function testItsRecordHasNoOptionsToChoose(): void
    {
        $variant = $this->leaveOneVariant();
        $this->readProduct();

        $details = $this->lastToolResult();
        self::assertArrayNotHasKey('options', $details);
        self::assertArrayNotHasKey('variants', $details);
        self::assertArrayNotHasKey('variant_of', $details);
        self::assertSame(self::PRODUCT, $details['product_id'] ?? null);
        self::assertSame(\count($variant->getOptionValues()), \count(Dig::array($details, 'option_values')), 'The only variant\'s values are shown.');
    }

    public function testItIsAddedByItsProductCode(): void
    {
        $variant = $this->leaveOneVariant();
        $sessionId = $this->readProduct();

        $this->client->request('POST', '/agent/cart/add', server: [
            'HTTP_X_SESSION_ID' => $sessionId,
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode(['product_id' => self::PRODUCT, 'quantity' => 1], \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();

        $order = $this->conversation($sessionId)->getOrder();
        self::assertInstanceOf(OrderInterface::class, $order);
        $item = $order->getItems()->first();
        self::assertInstanceOf(OrderItemInterface::class, $item);
        self::assertSame($variant->getCode(), $item->getVariant()?->getCode());
    }

    /** Disables every variant but the first, through SQL so the fixtures' entities stay untouched. */
    private function leaveOneVariant(): ProductVariantInterface
    {
        $variant = $this->variantOf(self::PRODUCT);
        $this->entityManager()->getConnection()->executeStatement(
            'UPDATE sylius_product_variant SET enabled = false WHERE product_id = ? AND id <> ?',
            [$this->product(self::PRODUCT)->getId(), $variant->getId()],
        );
        $this->entityManager()->clear();

        return $variant;
    }

    private function readProduct(): string
    {
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => self::PRODUCT], 'tu-1'),
            FakeProvider::text('Here it is.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Show me the Ethereal Drift T-shirt');

        return $sessionId;
    }
}
