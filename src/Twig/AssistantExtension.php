<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\AssistantAccess;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ChannelPreferencesInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\ContactLinks;
use Odiseo\SyliusShoppingAssistantPlugin\Settings\SharedCapGate;
use Odiseo\SyliusShoppingAssistantPlugin\Widget\WidgetContributorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `odiseo_shopping_assistant_enabled()`: false on a channel where the assistant is off, for a
 * session restricted access keeps out, and while a cap every visitor shares (day or month) is
 * reached: the store shows its fallback instead. `odiseo_shopping_assistant_widget()`: the texts
 * the channel sets for the widget (a null or empty entry keeps the plugin's text), what the
 * configuration says (`new_chat_button`, `link_hosts`), and what other packages add (`controllers`,
 * `translation_keys`, `extensions`). `contact_links` are where the widget sends a person it cannot
 * answer, by name: the configured ones, or the channel's contact email and phone number as `email`
 * and `phone`.
 */
final class AssistantExtension extends AbstractExtension
{
    /**
     * @param list<string>                         $linkHosts
     * @param iterable<WidgetContributorInterface> $contributors
     */
    public function __construct(
        private readonly ChannelPreferencesInterface $preferences,
        private readonly AssistantAccess $access,
        private readonly SharedCapGate $sharedCap,
        private readonly bool $newChatButton = true,
        private readonly ContactLinks $contactLinks = new ContactLinks([]),
        private readonly array $linkHosts = [],
        private readonly iterable $contributors = [],
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_shopping_assistant_enabled', $this->enabled(...)),
            new TwigFunction('odiseo_shopping_assistant_widget', $this->widget(...)),
        ];
    }

    public function enabled(): bool
    {
        return $this->preferences->enabled() && $this->access->isOpen() && !$this->sharedCap->isReached();
    }

    /** @return array{assistant_name: ?string, welcome_title: ?string, welcome_body: ?string, starter_chips: list<string>, new_chat_button: bool, link_hosts: list<string>, contact_links: array<string, array{label: string, url: string, detail?: ?string}>, controllers: list<string>, translation_keys: list<string>, extensions: array<string, mixed>} */
    public function widget(): array
    {
        $texts = $this->preferences->widgetTexts();
        $name = $texts['assistant_name'];
        $texts['assistant_name'] = null === $name || '' === $name ? null : mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);

        $controllers = [];
        $keys = [];
        $extensions = [];
        foreach ($this->contributors as $contributor) {
            $controllers = [...$controllers, ...$contributor->controllers()];
            $keys = [...$keys, ...$contributor->translationKeys()];
            $extensions = array_replace($extensions, $contributor->values());
        }

        return $texts + [
            'new_chat_button' => $this->newChatButton,
            'link_hosts' => $this->linkHosts,
            'contact_links' => $this->contactLinks->links(),
            'controllers' => array_values(array_unique($controllers)),
            'translation_keys' => array_values(array_unique($keys)),
            'extensions' => $extensions,
        ];
    }
}
