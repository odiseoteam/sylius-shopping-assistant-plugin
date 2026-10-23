<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Settings;

use Odiseo\AiConversationalAgentBundle\Budget\BudgetPolicy;
use Psr\Cache\CacheItemPoolInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Channel\Context\ChannelNotFoundException;

/**
 * Whether the day or month cap every visitor shares is reached on this channel. Asked on every
 * page that renders the widget, so the answer is kept a minute: a cap reached in between lets a
 * few more visitors see the assistant, and their turns still stop on the cap.
 */
final class SharedCapGate
{
    private const TTL_SECONDS = 60;

    public function __construct(
        private readonly BudgetPolicy $budget,
        private readonly ChannelContextInterface $channels,
        private readonly CacheItemPoolInterface $cache,
        private readonly ?string $timezone = null,
    ) {
    }

    public function isReached(): bool
    {
        try {
            $channel = $this->channels->getChannel()->getCode() ?? 'none';
        } catch (ChannelNotFoundException) {
            $channel = 'none';
        }
        $item = $this->cache->getItem('odiseo_shopping_assistant.shared_cap.' . $channel);
        if ($item->isHit()) {
            return true === $item->get();
        }

        $now = new \DateTimeImmutable('now', null === $this->timezone ? null : new \DateTimeZone($this->timezone));
        $reached = null !== $this->budget->sharedLimit($now);
        $this->cache->save($item->set($reached)->expiresAfter(self::TTL_SECONDS));

        return $reached;
    }
}
