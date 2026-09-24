<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Shipping;

interface PostalCodeHintInterface
{
    /** The shopper's delivery postal code, if the shop already knows it. */
    public function postalCode(): ?string;
}
