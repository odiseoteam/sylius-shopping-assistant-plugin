<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

/**
 * What a channel sets for the assistant beyond the configuration: whether it is on, the widget's
 * texts and the selling style. The plugin reads the configuration only (ConfiguredChannelPreferences);
 * a package that stores per-channel settings replaces the alias.
 */
interface ChannelPreferencesInterface
{
    /** Whether the assistant runs on the current channel. */
    public function enabled(): bool;

    /**
     * The widget's texts for the current channel and locale; null keeps the translated text.
     *
     * @return array{assistant_name: ?string, welcome_title: ?string, welcome_body: ?string, starter_chips: list<string>}
     */
    public function widgetTexts(): array;

    /** The selling style paragraph of the current channel; null keeps the configured one. */
    public function sellingStyle(): ?string;
}
