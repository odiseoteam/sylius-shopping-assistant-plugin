<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Statistics;

/** Los números de un período, sobre las conversaciones que empezaron en él. */
final class ConversationStatistics
{
    /** @param array<string, array{revenue: int, orders: int}> $sales ingreso y pedidos distintos, por moneda */
    public function __construct(
        public readonly int $conversations,
        public readonly int $carted,
        public readonly int $ordered,
        public readonly array $sales,
        public readonly float $spendUsd,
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
