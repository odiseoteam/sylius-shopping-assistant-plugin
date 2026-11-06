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
        public ?string $variantCode = null,
    ) {
    }

    /**
     * What a store measures of an add, by variant. Goes to the browser, never to the model.
     *
     * @return array{product_id: string, title: string, price: float, quantity: int}
     */
    public function added(int $quantity): array
    {
        return [
            'product_id' => $this->variantCode ?? $this->productId,
            'title' => $this->title,
            'price' => $this->unitPrice,
            'quantity' => $quantity,
        ];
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
