<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Settings;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\ContactLinks;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Sylius\Component\Core\Model\Channel;

final class ContactLinksTest extends TestCase
{
    public function testTheConfiguredLinksWin(): void
    {
        $configured = ['whatsapp' => ['label' => 'WhatsApp', 'url' => 'https://wa.me/5491100000000']];

        self::assertSame($configured, (new ContactLinks($configured, self::context(self::channel())))->links());
    }

    public function testWithoutThemTheChannelsEmailAndPhone(): void
    {
        self::assertSame([
            'email' => ['label' => 'info@shop.test', 'url' => 'mailto:info@shop.test'],
            'phone' => ['label' => '+54 11 1234-5678', 'url' => 'tel:+541112345678'],
        ], (new ContactLinks([], self::context(self::channel())))->links());
    }

    public function testWithoutAChannelThereAreNone(): void
    {
        self::assertSame([], (new ContactLinks([], self::context(null)))->links());
        self::assertSame([], (new ContactLinks([]))->links());
    }

    private static function channel(): Channel
    {
        $channel = new Channel();
        $channel->setContactEmail('info@shop.test');
        $channel->setContactPhoneNumber('+54 11 1234-5678');

        return $channel;
    }

    private static function context(?Channel $channel): ChannelContextInterface
    {
        return new class($channel) implements ChannelContextInterface {
            public function __construct(private readonly ?Channel $channel)
            {
            }

            public function getChannel(): \Sylius\Component\Channel\Model\ChannelInterface
            {
                return $this->channel ?? throw new ChannelNotFoundException();
            }
        };
    }
}
