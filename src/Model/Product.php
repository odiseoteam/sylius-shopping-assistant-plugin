<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Model;

use Odiseo\AiConversationalAgentBundle\Support\Scalar;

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
        public string $currency,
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
        public ?float $rating = null,
        public ?int $reviewCount = null,
        public ?string $variantCode = null,
        /** The image's path in the store's media, for a channel that needs it in another format. */
        public ?string $imagePath = null,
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
            'rating' => $this->rating,
            'review_count' => $this->reviewCount,
        ], static fn (mixed $v): bool => null !== $v);
    }

    /**
     * What the session keeps to render the card again without another read. The variant code
     * stays out of the summary: the model has one id per product.
     *
     * @return array<string, mixed>
     */
    public function toSeenData(): array
    {
        return $this->toSummary() + ['image_url' => $this->imageUrl, 'image_path' => $this->imagePath, 'url' => $this->url, 'variant_code' => $this->variantCode];
    }

    /** @param array<string, mixed> $data */
    public static function fromSeenData(string $id, array $data): self
    {
        return new self(
            productId: $id,
            title: Scalar::string($data['title'] ?? null),
            price: Scalar::float($data['price'] ?? null),
            currency: Scalar::string($data['currency'] ?? null),
            originalPrice: isset($data['original_price']) ? Scalar::float($data['original_price']) : null,
            brand: Scalar::nullableString($data['brand'] ?? null),
            imageUrl: Scalar::nullableString($data['image_url'] ?? null),
            url: Scalar::nullableString($data['url'] ?? null),
            category: Scalar::nullableString($data['category'] ?? null),
            labels: array_values(Scalar::stringMap($data['labels'] ?? null)),
            attributes: Scalar::stringMap($data['attributes'] ?? null),
            inStock: (bool) ($data['in_stock'] ?? true),
            shortDescription: Scalar::nullableString($data['short_description'] ?? null),
            options: self::options($data['options'] ?? null),
            optionValues: Scalar::stringMap($data['option_values'] ?? null),
            variantOf: Scalar::nullableString($data['variant_of'] ?? null),
            rating: isset($data['rating']) ? Scalar::float($data['rating']) : null,
            reviewCount: isset($data['review_count']) ? Scalar::int($data['review_count']) : null,
            variantCode: Scalar::nullableString($data['variant_code'] ?? null),
            imagePath: Scalar::nullableString($data['image_path'] ?? null),
        );
    }

    /** @return array<string, list<string>> */
    private static function options(mixed $value): array
    {
        $options = [];
        foreach (\is_array($value) ? $value : [] as $name => $values) {
            $options[(string) $name] = array_values(Scalar::stringMap($values));
        }

        return $options;
    }
}
