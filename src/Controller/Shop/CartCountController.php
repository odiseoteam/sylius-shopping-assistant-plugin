<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Controller\Shop;

use Odiseo\SyliusShoppingAssistantPlugin\Twig\ShopCartRuntime;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * The badge's number after the shop changed the cart on its own: its events carry no count.
 */
final class CartCountController
{
    public function __construct(private readonly ShopCartRuntime $cart)
    {
    }

    public function __invoke(): JsonResponse
    {
        $response = new JsonResponse(['count' => $this->cart->itemCount()]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
