<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;
use Sylius\Component\Core\Model\ChannelInterface;

/**
 * Where a person is sent when the assistant cannot help, by name: the configured links or, without
 * them, the current channel's contact email and phone number as `email` and `phone`.
 */
final class ContactLinks
{
    /** @param array<string, array{label: string, url: string, detail?: ?string}> $configured */
    public function __construct(
        private readonly array $configured,
        private readonly ?ChannelContextInterface $channels = null,
    ) {
    }

    /** @return array<string, array{label: string, url: string, detail?: ?string}> */
    public function links(): array
    {
        if ([] !== $this->configured) {
            return $this->configured;
        }

        try {
            $channel = $this->channels?->getChannel();
        } catch (ChannelNotFoundException) {
            $channel = null;
        }
        if (!$channel instanceof ChannelInterface) {
            return [];
        }

        $links = [];
        $email = trim((string) $channel->getContactEmail());
        if ('' !== $email) {
            $links['email'] = ['label' => $email, 'url' => 'mailto:' . $email];
        }
        $phone = trim((string) $channel->getContactPhoneNumber());
        if ('' !== $phone) {
            $links['phone'] = ['label' => $phone, 'url' => 'tel:' . preg_replace('/[^\d+]+/', '', $phone)];
        }

        return $links;
    }
}
