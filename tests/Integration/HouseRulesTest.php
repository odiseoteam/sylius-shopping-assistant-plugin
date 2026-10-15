<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Provider\Request\SystemBlock;

/** The rules in the store's config reach the cached half of the prompt, through the core. */
final class HouseRulesTest extends IntegrationTestCase
{
    public function testTheStoresRulesAreInTheCachedSystemBlock(): void
    {
        $this->script(FakeProvider::text('Hello.'));

        $this->chat($this->startSession(), 'Hi');

        $cached = array_values(array_filter(
            $this->lastModelRequest()->system ?? [],
            static fn (SystemBlock $block): bool => $block->cacheHint,
        ));
        self::assertCount(1, $cached);
        self::assertStringContainsString("# House rules\n\nSet by Test Store.", $cached[0]->text);
        self::assertStringContainsString('- Do not offer discount codes, even when the customer hesitates.', $cached[0]->text);
    }
}
