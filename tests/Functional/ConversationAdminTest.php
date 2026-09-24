<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Functional;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Sylius\Component\Core\Model\ChannelInterface;

final class ConversationAdminTest extends AdminTestCase
{
    public function testTheGridListsTheConversationWithItsChannelAndFirstMessage(): void
    {
        $this->conversationWithCart();

        $this->client->request('GET', '/admin/conversations/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Fashion Web Store');
        self::assertSelectorTextContains('table', 'Add the Ethereal Drift t-shirt');
    }

    public function testTheGridFiltersByStageAndChannel(): void
    {
        $this->conversationWithCart();
        $channel = $this->entityManager()->getRepository(ChannelInterface::class)->findOneBy(['code' => 'FASHION_WEB']);

        $this->client->request('GET', '/admin/conversations/', ['criteria' => ['stage' => 'carted', 'channel' => $channel?->getId()]]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Add the Ethereal Drift t-shirt');

        $this->client->request('GET', '/admin/conversations/', ['criteria' => ['stage' => 'ordered']]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('body', 'Add the Ethereal Drift t-shirt');
    }

    public function testTheDetailShowsTheTranscriptAndTheCart(): void
    {
        $id = $this->conversation($this->conversationWithCart())->getId();

        $this->client->request('GET', '/admin/conversations/' . $id);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Add the Ethereal Drift t-shirt');
        self::assertSelectorTextContains('body', 'Added it for you.');
        self::assertSelectorTextContains('body', 'Fashion Web Store');
    }

    public function testTheStatisticsCountTheConversationForItsChannel(): void
    {
        $this->conversationWithCart();

        $this->client->request('GET', '/admin/shopping-assistant/statistics', ['channel' => 'FASHION_WEB', 'period' => '7d']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Assistant statistics');
        self::assertSelectorTextContains('body', 'Added to cart');
    }

    private function conversationWithCart(): string
    {
        $variant = $this->variantOf('Ethereal_Drift_T_Shirt');
        $this->script(
            FakeProvider::toolCall('get_product_details', ['product_id' => 'Ethereal_Drift_T_Shirt'], 'tu-1'),
            FakeProvider::toolCall('add_to_cart', ['product_id' => (string) $variant->getCode(), 'quantity' => 1], 'tu-2'),
            FakeProvider::text('Added it for you.'),
        );
        $sessionId = $this->startSession();
        $this->chat($sessionId, 'Add the Ethereal Drift t-shirt');

        return $sessionId;
    }
}
