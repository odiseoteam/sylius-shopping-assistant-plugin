<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability\Presentation;

use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Session\ShopProvenance;

/** A product as a card shows it: resolved by provenance, with the session's values, never the model's. */
final class ProductCard
{
    /** The product for an id, or null with a note when the session never saw it. */
    public static function resolve(EnrichmentContext $context, mixed $rawId): ?Product
    {
        $record = PayloadGuard::seen($context, $rawId, ShopProvenance::KIND_PRODUCT, ShopProvenance::RESOLVE_HINT);

        return null === $record ? null : Product::fromSeenData($record->id, $record->data);
    }

    /**
     * The session's product for an id, with no note when missing. Partial frames use it: an id
     * still being written is not an error yet.
     */
    public static function seen(EnrichmentContext $context, mixed $rawId): ?Product
    {
        $id = \is_scalar($rawId) ? trim((string) $rawId) : '';

        return '' === $id ? null : ShopProvenance::product($context->tools->state, $id);
    }

    /** @return array<string, mixed> */
    public static function card(Product $product): array
    {
        return array_filter([
            'product_id' => $product->productId,
            'title' => $product->title,
            'brand' => $product->brand,
            'category' => $product->category,
            'price' => $product->price,
            'original_price' => $product->originalPrice,
            'currency' => $product->currency,
            'image_url' => $product->imageUrl,
            'image_path' => $product->imagePath,
            'url' => $product->url,
            'in_stock' => $product->inStock,
            'has_options' => $product->hasOptions() ? true : null,
            'option_values' => [] !== $product->optionValues ? $product->optionValues : null,
            'variant_of' => $product->variantOf,
            'rating' => $product->rating,
            'review_count' => $product->reviewCount,
            'variant_code' => $product->variantCode,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
