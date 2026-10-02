<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

/** Schema pieces every card's tool shares. */
final class CardSchema
{
    /** @return array<string, string> */
    public static function productId(): array
    {
        return ['type' => 'string', 'description' => 'product_id returned by a tool this session.'];
    }

    /** @return array<string, string|int> */
    public static function title(string $what): array
    {
        return ['type' => 'string', 'maxLength' => 80, 'description' => \sprintf('Short heading for the %s.', $what)];
    }
}
