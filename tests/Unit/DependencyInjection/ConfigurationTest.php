<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;

/** The catalog search settings and the cards' chip notes. */
final class ConfigurationTest extends TestCase
{
    public function testTheChipNotesDefaultToTheShopCardsAndAStoreReplacesOne(): void
    {
        $default = (new Processor())->processConfiguration(new Configuration(), []);
        $store = (new Processor())->processConfiguration(new Configuration(), [
            ['presentation' => ['chip_notes' => ['checkout' => '']]],
        ]);

        self::assertSame(ShoppingAssistantConfig::CHIP_NOTES['checkout'], Dig::value($default, 'presentation', 'chip_notes', 'checkout'));
        self::assertSame('', Dig::value($default, 'presentation', 'chip_notes', 'plan'));
        self::assertSame('', Dig::value($store, 'presentation', 'chip_notes', 'checkout'));
        self::assertSame(ShoppingAssistantConfig::CHIP_NOTES['products'], Dig::value($store, 'presentation', 'chip_notes', 'products'));
    }
}
