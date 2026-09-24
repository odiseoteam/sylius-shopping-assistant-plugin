<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Order;

/**
 * Records that the agent touched this session's cart. That is all attribution needs: in Sylius
 * the cart and the order are one entity, so the link survives checkout.
 */
interface OrderAttributorInterface
{
    public function attributeCart(string $sessionId): void;
}
