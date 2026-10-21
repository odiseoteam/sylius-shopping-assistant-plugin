<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

/** Every channel as the configuration says: on, with the translated texts and the configured style. */
final class ConfiguredChannelPreferences implements ChannelPreferencesInterface
{
    public function enabled(): bool
    {
        return true;
    }

    public function widgetTexts(): array
    {
        return ['assistant_name' => null, 'welcome_title' => null, 'welcome_body' => null, 'starter_chips' => []];
    }

    public function sellingStyle(): ?string
    {
        return null;
    }
}
