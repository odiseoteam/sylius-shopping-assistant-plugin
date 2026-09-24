<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Twig;

use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * The cart badge's starting number. The shopper may arrive with items already in the cart, so the
 * widget renders the count instead of waiting for the first turn to report it.
 */
final class ShopCartRuntime implements RuntimeExtensionInterface
{
    public function __construct(private readonly CartContextInterface $cartContext)
    {
    }

    public function itemCount(): int
    {
        try {
            $cart = $this->cartContext->getCart();
        } catch (CartNotFoundException) {
            return 0;
        }

        return $cart->getTotalQuantity();
    }
}
