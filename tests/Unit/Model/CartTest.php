<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Model;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;
use Odiseo\SyliusShoppingAssistantPlugin\Model\CartLine;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    public function testTheSummaryBreaksTheTotalDownSoTheModelDoesNotGuessAtTheDifference(): void
    {
        $cart = new Cart([new CartLine('TEE', 'Tee', 29.0, 1, 29.0)], 'USD', itemsTotal: 29.0, shippingTotal: 5.99, total: 34.99);

        self::assertSame('1 item(s): items USD 29.00, shipping USD 5.99, total USD 34.99', $cart->summary());
    }

    public function testAnOrderDiscountShowsInTheSummary(): void
    {
        $cart = new Cart([new CartLine('TEE', 'Tee', 50.0, 2, 100.0)], 'USD', itemsTotal: 100.0, shippingTotal: 5.0, promotionTotal: -10.0, total: 95.0);

        self::assertSame('2 item(s): items USD 100.00, shipping USD 5.00, discount USD -10.00, total USD 95.00', $cart->summary());
    }

    public function testWithoutShippingOrDiscountTheSummaryKeepsToItemsAndTotal(): void
    {
        $cart = new Cart([new CartLine('TEE', 'Tee', 29.0, 1, 29.0)], 'USD', itemsTotal: 29.0, total: 29.0);

        self::assertSame('1 item(s): items USD 29.00, total USD 29.00', $cart->summary());
    }
}
