<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

/**
 * A catalog record in one of three shapes. Simple: bought as is. Family: has `options` (each
 * with its values) and is bought as one of its variants; its price is the "from" price of the
 * cheapest in-stock variant. Variant: listed in `ProductDetails::$variants`, with its own id,
 * `optionValues` and the family in `variantOf`.
 */
final readonly class Product
{
    /**
     * @param array<string, string>       $attributes
     * @param array<string, list<string>> $options
     * @param array<string, string>       $optionValues
     * @param list<string>                $labels
     */
    public function __construct(
        public string $productId,
        public string $title,
        public float $price,
        public string $currency = 'ARS',
        public ?float $originalPrice = null,
        public ?string $brand = null,
        public ?string $imageUrl = null,
        public ?string $url = null,
        public ?string $category = null,
        public array $labels = [],
        public array $attributes = [],
        public bool $inStock = true,
        public ?string $shortDescription = null,
        public array $options = [],
        public array $optionValues = [],
        public ?string $variantOf = null,
    ) {
    }

    public function hasOptions(): bool
    {
        return [] !== $this->options;
    }

    /**
     * What the model sees in a search result.
     *
     * @return array<string, mixed>
     */
    public function toSummary(): array
    {
        return array_filter([
            'product_id' => $this->productId,
            'title' => $this->title,
            'brand' => $this->brand,
            'price' => $this->price,
            'original_price' => $this->originalPrice,
            'currency' => $this->currency,
            'category' => $this->category,
            'in_stock' => $this->inStock,
            'short_description' => $this->shortDescription,
            'options' => [] !== $this->options ? $this->options : null,
            'option_values' => [] !== $this->optionValues ? $this->optionValues : null,
            'variant_of' => $this->variantOf,
            'attributes' => [] !== $this->attributes ? $this->attributes : null,
            'labels' => [] !== $this->labels ? $this->labels : null,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * What the session keeps to render the card again without another read.
     *
     * @return array<string, mixed>
     */
    public function toSeenData(): array
    {
        return $this->toSummary() + ['image_url' => $this->imageUrl, 'url' => $this->url];
    }

    /** @param array<string, mixed> $data */
    public static function fromSeenData(string $id, array $data): self
    {
        return new self(
            productId: $id,
            title: (string) ($data['title'] ?? ''),
            price: (float) ($data['price'] ?? 0),
            currency: (string) ($data['currency'] ?? 'ARS'),
            originalPrice: isset($data['original_price']) ? (float) $data['original_price'] : null,
            brand: $data['brand'] ?? null,
            imageUrl: $data['image_url'] ?? null,
            url: $data['url'] ?? null,
            category: $data['category'] ?? null,
            labels: \is_array($data['labels'] ?? null) ? array_values(array_map(strval(...), $data['labels'])) : [],
            attributes: \is_array($data['attributes'] ?? null) ? $data['attributes'] : [],
            inStock: (bool) ($data['in_stock'] ?? true),
            shortDescription: $data['short_description'] ?? null,
            options: \is_array($data['options'] ?? null) ? $data['options'] : [],
            optionValues: \is_array($data['option_values'] ?? null) ? $data['option_values'] : [],
            variantOf: $data['variant_of'] ?? null,
        );
    }
}
