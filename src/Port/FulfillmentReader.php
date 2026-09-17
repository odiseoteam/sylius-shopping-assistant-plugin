<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\SyliusShoppingAssistantPlugin\Model\FulfillmentOption;

interface FulfillmentReader
{
    /**
     * Retiro y envío para el carrito de la sesión. El costo del envío depende del código
     * postal: sin uno (del argumento, del carrito o de la sesión) se devuelve sin cotizar.
     *
     * @return list<FulfillmentOption>
     */
    public function options(?string $postalCode): array;
}
