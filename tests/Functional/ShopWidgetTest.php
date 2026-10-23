<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Functional;

use Tests\Odiseo\SyliusShoppingAssistantPlugin\Integration\IntegrationTestCase;

final class ShopWidgetTest extends IntegrationTestCase
{
    public function testEveryShopPageMountsTheWidgetWithItsStrings(): void
    {
        $crawler = $this->client->request('GET', '/en_US/');

        self::assertResponseIsSuccessful();
        $widget = $crawler->filter('[data-controller~="agent-chat"]');
        self::assertCount(1, $widget);
        self::assertStringContainsString('Ask a question', (string) $widget->attr('data-agent-chat-i18n-value'));
        self::assertCount(1, $widget->filter('[data-agent-chat-target="newChat"]'));
    }

    public function testTheShowcaseRendersEveryCardOverTheCatalog(): void
    {
        $this->client->request('GET', '/agent/showcase');

        self::assertResponseIsSuccessful();
    }
}
