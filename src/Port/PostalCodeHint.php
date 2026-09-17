<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

interface PostalCodeHint
{
    /** El código postal de entrega que la tienda ya conoce del comprador, si hay uno. */
    public function postalCode(): ?string;
}
