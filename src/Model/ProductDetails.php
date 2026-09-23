<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

/**
 * A product's full record: description, specs and, for a family, its purchasable variants.
 * Variants enter provenance with the record.
 */
final readonly class ProductDetails
{
    /**
     * @param array<string, string> $specs
     * @param list<Product>         $variants
     */
    public function __construct(
        public Product $product,
        public ?string $longDescription = null,
        public array $specs = [],
        public array $variants = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return array_filter($this->product->toSummary() + [
            'long_description' => $this->longDescription,
            'specs' => [] !== $this->specs ? $this->specs : null,
            'variants' => [] !== $this->variants
                ? array_map(static fn (Product $v): array => $v->toSummary(), $this->variants)
                : null,
        ], static fn (mixed $v): bool => null !== $v);
    }
}
