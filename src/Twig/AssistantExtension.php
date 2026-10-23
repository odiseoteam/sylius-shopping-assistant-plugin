<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\AssistantAccess;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ChannelPreferencesInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\SharedCapGate;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Sylius\Component\Core\Model\ChannelInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `odiseo_shopping_assistant_enabled()`: false on a channel whose configuration turns the assistant
 * off, for a session restricted access keeps out, and while a cap every visitor shares (day or
 * month) is reached: the store shows its fallback instead. `odiseo_shopping_assistant_widget()`:
 * the texts the channel sets for the widget; a null or empty entry keeps the plugin's text.
 * `new_chat_button` and `link_hosts` come from the plugin's configuration. `contact_email` and
 * `contact_whatsapp` are where the widget sends a person it cannot answer: the configured ones, or
 * the channel's contact email and phone number.
 */
final class AssistantExtension extends AbstractExtension
{
    public function __construct(
        private readonly ChannelPreferencesInterface $preferences,
        private readonly AssistantAccess $access,
        private readonly SharedCapGate $sharedCap,
        private readonly ChannelContextInterface $channels,
        private readonly bool $newChatButton = true,
        private readonly string $contactEmail = '',
        private readonly string $contactWhatsappUrl = '',
        /** @var list<string> */
        private readonly array $linkHosts = [],
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_shopping_assistant_enabled', $this->enabled(...)),
            new TwigFunction('odiseo_shopping_assistant_widget', $this->widget(...)),
        ];
    }

    /** @return array{contact_email: string, contact_whatsapp: string} */
    private function contact(): array
    {
        try {
            $channel = $this->channels->getChannel();
        } catch (ChannelNotFoundException) {
            $channel = null;
        }
        $email = '' !== $this->contactEmail ? $this->contactEmail : ($channel instanceof ChannelInterface ? (string) $channel->getContactEmail() : '');
        $phone = $channel instanceof ChannelInterface ? preg_replace('/\D+/', '', (string) $channel->getContactPhoneNumber()) : '';

        return [
            'contact_email' => $email,
            'contact_whatsapp' => '' !== $this->contactWhatsappUrl ? $this->contactWhatsappUrl : ('' === $phone ? '' : 'https://wa.me/' . $phone),
        ];
    }

    public function enabled(): bool
    {
        return $this->preferences->enabled() && $this->access->isOpen() && !$this->sharedCap->isReached();
    }

    /** @return array{assistant_name: ?string, welcome_title: ?string, welcome_body: ?string, starter_chips: list<string>, new_chat_button: bool, link_hosts: list<string>, contact_email: string, contact_whatsapp: string} */
    public function widget(): array
    {
        $texts = $this->preferences->widgetTexts() + ['new_chat_button' => $this->newChatButton, 'link_hosts' => $this->linkHosts] + $this->contact();
        $name = $texts['assistant_name'];
        $texts['assistant_name'] = null === $name || '' === $name ? null : mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);

        return $texts;
    }
}
