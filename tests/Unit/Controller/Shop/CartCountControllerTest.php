<?php

declare(strict_types=1);

namespace Tests\Odiseo\SyliusShoppingAssistantPlugin\Unit\Controller\Shop;

use Odiseo\SyliusShoppingAssistantPlugin\Controller\Shop\CartCountController;
use Odiseo\SyliusShoppingAssistantPlugin\Twig\ShopCartRuntime;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;
use Sylius\Component\Order\Model\OrderInterface;

final class CartCountControllerTest extends TestCase
{
    public function testAnswersTheCartsTotalQuantityUncached(): void
    {
        $cart = $this->createStub(OrderInterface::class);
        $cart->method('getTotalQuantity')->willReturn(3);
        $context = $this->createStub(CartContextInterface::class);
        $context->method('getCart')->willReturn($cart);

        $response = (new CartCountController(new ShopCartRuntime($context)))();

        self::assertSame(['count' => 3], json_decode((string) $response->getContent(), true));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testAnswersZeroWithoutACart(): void
    {
        $context = $this->createStub(CartContextInterface::class);
        $context->method('getCart')->willThrowException(new CartNotFoundException());

        $response = (new CartCountController(new ShopCartRuntime($context)))();

        self::assertSame(['count' => 0], json_decode((string) $response->getContent(), true));
    }
}
