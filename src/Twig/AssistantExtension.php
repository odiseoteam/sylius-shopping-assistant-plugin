<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Odiseo\SyliusShoppingAssistantPlugin\Settings\ChannelPreferencesInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `odiseo_shopping_assistant_enabled()`: false on a channel whose configuration turns the assistant
 * off. `odiseo_shopping_assistant_widget()`: the texts the channel sets for the widget; a null or
 * empty entry keeps the plugin's text.
 */
final class AssistantExtension extends AbstractExtension
{
    public function __construct(
        private readonly ChannelPreferencesInterface $preferences,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('odiseo_shopping_assistant_enabled', $this->preferences->enabled(...)),
            new TwigFunction('odiseo_shopping_assistant_widget', $this->widget(...)),
        ];
    }

    /** @return array{assistant_name: ?string, welcome_title: ?string, welcome_body: ?string, starter_chips: list<string>} */
    public function widget(): array
    {
        $texts = $this->preferences->widgetTexts();
        $name = $texts['assistant_name'];
        $texts['assistant_name'] = null === $name || '' === $name ? null : mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);

        return $texts;
    }
}
