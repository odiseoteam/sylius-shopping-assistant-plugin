<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Odiseo\SyliusShoppingAssistantPlugin\Port\PostalCodeHint;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Order\Context\CartContextInterface;

/** Default: the postal code of the cart's shipping address, if set. */
final class CartPostalCodeHint implements PostalCodeHint
{
    public function __construct(private readonly CartContextInterface $cartContext)
    {
    }

    public function postalCode(): ?string
    {
        /** @var OrderInterface $cart */
        $cart = $this->cartContext->getCart();
        $postcode = $cart->getShippingAddress()?->getPostcode();

        return null !== $postcode && '' !== $postcode ? $postcode : null;
    }
}
