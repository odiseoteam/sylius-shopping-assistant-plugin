<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class CartLine
{
    /** @param array<string, string> $optionValues */
    public function __construct(
        public string $productId,
        public string $title,
        public float $unitPrice,
        public int $quantity,
        public float $lineTotal,
        public ?string $imageUrl = null,
        public array $optionValues = [],
        public ?string $variantOf = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'product_id' => $this->productId,
            'title' => $this->title,
            'unit_price' => $this->unitPrice,
            'quantity' => $this->quantity,
            'line_total' => $this->lineTotal,
            'image_url' => $this->imageUrl,
            'option_values' => [] !== $this->optionValues ? $this->optionValues : null,
            'variant_of' => $this->variantOf,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
