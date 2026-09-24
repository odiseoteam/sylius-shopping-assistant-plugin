<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Shipping;

use Odiseo\SyliusShoppingAssistantPlugin\Model\FulfillmentOption;

interface FulfillmentReaderInterface
{
    /**
     * Pickup and shipping for the session cart. Shipping cost depends on the postal code; without
     * one (from the argument, the cart or the session) it comes back unquoted.
     *
     * @return list<FulfillmentOption>
     */
    public function options(?string $postalCode): array;
}
