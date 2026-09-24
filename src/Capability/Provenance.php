<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Session\Provenance as SeenRecords;
use Odiseo\AiConversationalAgentBundle\Session\SeenRecord;
use Odiseo\AiConversationalAgentBundle\Session\TurnState;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;

/**
 * How a product enters the session's provenance and how it is read back. An id the session
 * never saw can't reach a write or a card. Lookup is the core's (case-insensitive); this class
 * only knows the product's shape.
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
        $record = SeenRecords::find($state, $productId, self::KIND_PRODUCT);

        return null === $record ? null : Product::fromSeenData($record->id, $record->data);
    }

    public static function hasSeenProduct(TurnState $state, string $productId): bool
    {
        return SeenRecords::hasSeen($state, $productId);
    }
}
