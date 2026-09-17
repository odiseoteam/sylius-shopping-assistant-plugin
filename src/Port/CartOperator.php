<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Port;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;

/**
 * Las únicas escrituras del agente. Cada una llega después de los gates (proveniencia,
 * opciones, topes) y devuelve el carrito entero; la tienda sigue aplicando sus propias reglas
 * (stock, límites) por su cuenta.
 */
interface CartOperator
{
    public function cart(): Cart;

    /**
     * Deja el carrito de la sesión persistido antes de un turno en streaming: la sesión PHP se
     * guarda al emitir la respuesta, así que un carrito creado durante el stream no quedaría
     * asociado al invitado.
     */
    public function ensureCart(): void;

    /** @throws Unavailable */
    public function add(string $productId, int $quantity): Cart;

    public function updateQuantity(string $productId, int $quantity): Cart;

    public function remove(string $productId): Cart;

    /** Adónde confirma la compra el cliente; la URL la pone el host, nunca el modelo. */
    public function checkoutUrl(): string;
}
