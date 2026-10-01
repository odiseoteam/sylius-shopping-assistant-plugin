<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Cart;

use Odiseo\SyliusShoppingAssistantPlugin\Model\Cart;

/**
 * The agent's only writes. Each runs after the gates (provenance, options, caps) and returns the
 * whole cart; the shop still applies its own rules (stock, limits).
 */
interface CartOperatorInterface
{
    public function cart(): Cart;

    /**
     * Saves the session cart before a streamed turn. The PHP session is written when the response
     * starts, so a cart created mid-stream would not stay linked to the guest.
     */
    public function ensureCart(): void;

    /** @throws \Odiseo\SyliusShoppingAssistantPlugin\Exception\UnavailableException */
    public function add(string $productId, int $quantity): Cart;

    public function updateQuantity(string $productId, int $quantity): Cart;

    public function remove(string $productId): Cart;

    /** Where the customer confirms the purchase. The host sets the URL, never the model. */
    public function checkoutUrl(): string;
}
