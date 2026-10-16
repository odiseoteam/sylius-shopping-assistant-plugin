<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Capability;

use Odiseo\AiConversationalAgentBundle\Presentation\PresentationComponent;
use Odiseo\SyliusShoppingAssistantPlugin\Capability\PresentationCapability;
use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use PHPUnit\Framework\TestCase;

/** Each card says what it already shows, so the chips beside it do not repeat it. */
final class ChipNotesTest extends TestCase
{
    public function testACardCarriesItsDefaultNoteAndOneWithoutANoteHasNone(): void
    {
        $cards = $this->cards(new ShoppingAssistantConfig());

        self::assertSame(ShoppingAssistantConfig::CHIP_NOTES['products'], $cards['products']->chipNote);
        self::assertSame(ShoppingAssistantConfig::CHIP_NOTES['comparison'], $cards['comparison']->chipNote);
        self::assertSame('', $cards['plan']->chipNote);
    }

    public function testAStoreNoteReplacesTheDefaultAndAnEmptyOneIsLeftOut(): void
    {
        $cards = $this->cards(new ShoppingAssistantConfig(chipNotes: ['products' => 'The card has no add button.', 'comparison' => '']));

        self::assertSame('The card has no add button.', $cards['products']->chipNote);
        self::assertSame('', $cards['comparison']->chipNote);
    }

    public function testTheCheckoutNoteComesFromTheConfig(): void
    {
        self::assertSame(ShoppingAssistantConfig::CHIP_NOTES['checkout'], (new ShoppingAssistantConfig())->chipNote('checkout'));
        self::assertSame('', (new ShoppingAssistantConfig())->chipNote('order_status'));
    }

    /** @return array<string, PresentationComponent> */
    private function cards(ShoppingAssistantConfig $config): array
    {
        $cards = [];
        foreach ((new PresentationCapability($config))->components() as $component) {
            $cards[$component->component] = $component;
        }

        return $cards;
    }
}
