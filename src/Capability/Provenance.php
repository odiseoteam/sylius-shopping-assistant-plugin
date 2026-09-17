<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiAgentBundle\Session\SeenRecord;
use Odiseo\AiAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;

/**
 * Cómo entra un producto en la proveniencia de la sesión y cómo se lo recupera. Un id que la
 * sesión no vio no llega a una escritura ni a una card.
 */
final class Provenance
{
    public const KIND_PRODUCT = 'product';
    public const KIND_ORDER = 'order';

    public const RESOLVE_HINT = 'call get_product_details with this exact id (text search does not match product ids), or find it via search_products or order history';

    public static function remember(TurnState $state, Product ...$products): void
    {
        foreach ($products as $product) {
            $state->remember(new SeenRecord($product->productId, self::KIND_PRODUCT, $product->toSeenData()));
        }
    }

    public static function product(TurnState $state, string $productId): ?Product
    {
        $record = $state->seen($productId);
        if (null === $record || self::KIND_PRODUCT !== $record->kind) {
            return null;
        }

        return Product::fromSeenData($record->id, $record->data);
    }

    /** Los ids se comparan sin distinguir mayúsculas: el modelo a veces los escribe distinto. */
    public static function hasSeenProduct(TurnState $state, string $productId): bool
    {
        if ($state->hasSeen($productId)) {
            return true;
        }
        foreach ($state->seenIds() as $id) {
            if (0 === strcasecmp($id, $productId)) {
                return true;
            }
        }

        return false;
    }
}
