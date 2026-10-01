<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Order;

interface OrderReaderInterface
{
    /**
     * The session customer's orders, newest first.
     *
     * @return list<Order>
     *
     * @throws \Odiseo\SyliusShoppingAssistantPlugin\Exception\SignInRequiredException
     */
    public function recent(int $limit): array;

    /** @throws \Odiseo\SyliusShoppingAssistantPlugin\Exception\SignInRequiredException */
    public function find(string $orderId): ?Order;
}
