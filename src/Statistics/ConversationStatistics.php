<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Statistics;

/** A period's numbers, over the conversations that started in it. */
final class ConversationStatistics
{
    /**
     * @param array<string, array{revenue: int, orders: int}>      $sales       revenue and distinct orders, per currency
     * @param list<array{model: string, calls: int, usd: float}> $spendByModel the spend per model and provider, most first
     */
    public function __construct(
        public readonly int $conversations,
        public readonly int $carted,
        public readonly int $ordered,
        public readonly array $sales,
        public readonly float $spendUsd,
        public readonly array $spendByModel = [],
    ) {
    }

    public function rate(int $count): float
    {
        return 0 === $this->conversations ? 0.0 : $count / $this->conversations;
    }

    public function spendPerConversation(): float
    {
        return 0 === $this->conversations ? 0.0 : $this->spendUsd / $this->conversations;
    }
}
