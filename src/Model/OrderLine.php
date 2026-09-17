<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

final readonly class OrderLine
{
    /** @param array<string, string> $optionValues */
    public function __construct(
        public string $productId,
        public string $title,
        public int $quantity,
        public float $unitPrice,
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
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'option_values' => [] !== $this->optionValues ? $this->optionValues : null,
            'variant_of' => $this->variantOf,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
