<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;

/** search_policies reads the store's knowledge files through the core, a whole section per hit. */
final class KnowledgeTest extends IntegrationTestCase
{
    public function testAGuideAndAPolicyFromTheKnowledgeFilesAreFound(): void
    {
        $this->script(
            FakeProvider::toolCall('search_policies', ['query' => 'exchanging jeans for another size'], 'tu-1'),
            FakeProvider::text('You can exchange them.'),
        );

        $this->chat($this->startSession(), 'Can I exchange the jeans?');

        $messages = json_encode($this->lastModelRequest()->messages ?? [], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
        self::assertStringContainsString('\"policy_id\":\"returns\"', $messages);
        self::assertStringContainsString('## Can I exchange an item for another size?', $messages);
        self::assertStringContainsString('\"policy_id\":\"jeans\"', $messages);
    }
}
