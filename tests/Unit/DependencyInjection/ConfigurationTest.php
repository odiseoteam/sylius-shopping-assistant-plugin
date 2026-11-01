<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\DependencyInjection;

use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;
use Odiseo\SyliusShoppingAssistantPlugin\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Tests\Odiseo\SyliusShoppingAssistantPlugin\Double\Dig;

/** The catalog search settings, the cards' chip notes and the selling style. */
final class ConfigurationTest extends TestCase
{
    public function testTheSellingStyleIsThePresetsParagraphOrTheStoresTextForIt(): void
    {
        $style = function (array $styleConfig): string {
            $config = $this->process(['selling_style' => $styleConfig]);
            /** @var array<string, ?string> $presets */
            $presets = Dig::array($config, 'selling_style', 'presets');

            return ShoppingAssistantConfig::sellingStyleText(Dig::string($config, 'selling_style', 'preset'), $presets);
        };

        self::assertSame(ShoppingAssistantConfig::SELLING_STYLES['educational'], $style([]));
        self::assertSame('', $style(['preset' => 'off']));
        self::assertSame('Preguntá antes de mostrar.', $style(['presets' => ['educational' => 'Preguntá antes de mostrar.']]));
        self::assertSame('Ask the budget first.', $style(['preset' => 'custom', 'presets' => ['custom' => 'Ask the budget first.']]));
    }

    public function testCustomNeedsItsTextAndAnUnknownPresetOrALongTextFails(): void
    {
        foreach ([['preset' => 'custom'], ['presets' => ['promotional' => 'Push hard.']], ['presets' => ['educational' => str_repeat('x', ShoppingAssistantConfig::MAX_SELLING_STYLE_CHARS + 1)]]] as $style) {
            try {
                $this->process(['selling_style' => $style]);
                self::fail('Accepted ' . json_encode($style));
            } catch (InvalidConfigurationException $e) {
                self::assertStringContainsString('selling_style', $e->getMessage());
            }
        }
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }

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

    public function testAccessIsOpenUnlessTheStoreRestrictsIt(): void
    {
        self::assertSame(['restricted' => false, 'token' => '', 'query_parameter' => 'agent'], $this->process([])['access']);
        self::assertSame(
            ['restricted' => true, 'token' => 'secret', 'query_parameter' => 'asistente'],
            $this->process(['access' => ['restricted' => true, 'token' => 'secret', 'query_parameter' => 'asistente']])['access'],
        );
    }

    public function testTheContactIsTheChannelsUnlessTheStoreSetsOne(): void
    {
        self::assertSame(['links' => []], $this->process([])['contact']);
        self::assertSame(
            ['whatsapp' => ['label' => 'WhatsApp', 'url' => 'https://wa.me/5491100000000', 'detail' => null]],
            Dig::value($this->process(['contact' => ['links' => ['whatsapp' => ['label' => 'WhatsApp', 'url' => 'https://wa.me/5491100000000']]]]), 'contact', 'links'),
        );
        self::assertSame(
            'info@shop.test',
            Dig::value($this->process(['contact' => ['links' => ['email' => ['label' => 'Email us', 'url' => 'mailto:info@shop.test', 'detail' => 'info@shop.test']]]]), 'contact', 'links', 'email', 'detail'),
        );
    }

    public function testAContactLinkIsHttpsMailtoOrTel(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['contact' => ['links' => ['shop' => ['label' => 'Shop', 'url' => 'javascript:alert(1)']]]]);
    }

    public function testAContactLinkNameFitsAPlaceholder(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['contact' => ['links' => ['Whats App' => ['label' => 'WhatsApp', 'url' => 'https://wa.me/5491100000000']]]]);
    }

    public function testTheNewChatButtonIsShownUnlessTheStoreTurnsItOff(): void
    {
        self::assertTrue(Dig::value($this->process([]), 'widget', 'new_chat_button'));
        self::assertSame([], Dig::value($this->process([]), 'widget', 'link_hosts'));
        self::assertSame(['wa.me'], Dig::value($this->process(['widget' => ['link_hosts' => ['wa.me']]]), 'widget', 'link_hosts'));
        self::assertFalse(Dig::value($this->process(['widget' => ['new_chat_button' => false]]), 'widget', 'new_chat_button'));
    }

    public function testAStoreCannotSetWhoTheAssistantTalksWith(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageMatches('/identity.audience/');

        (new Processor())->processConfiguration(new Configuration(), [['identity' => ['audience' => 'anyone']]]);
    }
}
