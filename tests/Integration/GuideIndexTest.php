<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration;

use Odiseo\AiConversationalAgentBundle\Provider\Fake\FakeProvider;
use Odiseo\AiConversationalAgentBundle\Provider\Request\SystemBlock;

/** The store's guides are listed in the cached prompt, with the tool that reads them and the selling style. */
final class GuideIndexTest extends IntegrationTestCase
{
    public function testTheStoresGuidesAreInTheCachedSystemBlock(): void
    {
        $this->script(FakeProvider::text('Hello.'));

        $this->chat($this->startSession(), 'Hi');

        $cached = array_values(array_filter(
            $this->lastModelRequest()->system ?? [],
            static fn (SystemBlock $block): bool => $block->cacheHint,
        ));
        self::assertCount(1, $cached);
        self::assertStringContainsString("# Guides\n\nWhen a request touches one of these guides, read it with search_knowledge", $cached[0]->text);
        self::assertStringContainsString("\n- Jeans: To choose jeans (men's or women's, size) and what to wear them with.\n", $cached[0]->text);
        self::assertStringNotContainsString('- Returns and refunds', $cached[0]->text);
        self::assertStringContainsString("\n- When someone asks for a category listed under Guides without saying what they need,", $cached[0]->text);
    }
}
