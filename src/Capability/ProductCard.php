<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Capability;

use Odiseo\AiConversationalAgentBundle\Presentation\EnrichmentContext;
use Odiseo\AiConversationalAgentBundle\Presentation\PayloadGuard;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;

/** Lo que un producto es en una card: resuelto por proveniencia y con valores canónicos de la sesión, nunca del modelo. */
final class ProductCard
{
    /** El producto detrás de un id, o null con una nota cuando la sesión nunca lo vio. */
    public static function resolve(EnrichmentContext $context, mixed $rawId): ?Product
    {
        $record = PayloadGuard::seen($context, $rawId, Provenance::KIND_PRODUCT, Provenance::RESOLVE_HINT);

        return null === $record ? null : Product::fromSeenData($record->id, $record->data);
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
            'url' => $product->url,
            'in_stock' => $product->inStock,
            'has_options' => $product->hasOptions() ? true : null,
            'option_values' => [] !== $product->optionValues ? $product->optionValues : null,
            'variant_of' => $product->variantOf,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
