<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

/**
 * Deja constancia de que el agente tocó el carrito de esta sesión. Es lo único que hace falta
 * para la atribución: en Sylius el carrito y el pedido son la misma entidad, así que la
 * relación sobrevive al checkout sin rehacerse.
 */
interface OrderAttributor
{
    public function attributeCart(string $sessionId): void;
}
