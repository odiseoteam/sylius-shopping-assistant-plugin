<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;

interface OrderReader
{
    /**
     * The session customer's orders, newest first.
     *
     * @return list<Order>
     *
     * @throws SignInRequired
     */
    public function recent(int $limit): array;

    /** @throws SignInRequired */
    public function find(string $orderId): ?Order;
}
