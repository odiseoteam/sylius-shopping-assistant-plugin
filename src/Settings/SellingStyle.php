<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

use Odiseo\SyliusShoppingAssistantPlugin\Config\ShoppingAssistantConfig;

/**
 * The selling style paragraph in force: the channel's, else the configured one.
 */
final class SellingStyle
{
    /** @param array<string, ?string> $presets the store's texts by preset, from the configuration */
    public function __construct(
        private readonly ChannelPreferencesInterface $preferences,
        private readonly string $preset = 'educational',
        private readonly array $presets = [],
    ) {
    }

    public function text(): string
    {
        return $this->preferences->sellingStyle() ?? $this->configured();
    }

    /** The text a preset shows, for the store or by default. */
    public function presetText(string $preset): string
    {
        return 'custom' === $preset ? ($this->presets['custom'] ?? '') : ShoppingAssistantConfig::sellingStyleText($preset, $this->presets);
    }

    public function configuredPreset(): string
    {
        return $this->preset;
    }

    private function configured(): string
    {
        return ShoppingAssistantConfig::sellingStyleText($this->preset, $this->presets);
    }
}
