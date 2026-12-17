<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Catalog;

use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Odiseo\AiConversationalAgentBundle\Support\Scalar;
use Odiseo\SyliusShoppingAssistantPlugin\Model\Product;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Sylius\Component\Attribute\Model\AttributeValueInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ImageInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Component\Product\Model\ProductOptionValueInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Maps Sylius entities to the records the model sees. An effectively simple product (simple, or a
 * family with a single enabled variant) uses the product code as id; a family has `options` and
 * variants (variant code as id, `variantOf` = product code). Price and stock come from the current channel, which is
 * canonical even when the search index lags.
 */
final class ProductMapper
{
    private const ROOT_CATEGORY_LEVEL = 1;

    private const IMAGE_FILTER = 'sylius_shop_product_thumbnail';

    public function __construct(
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly ProductVariantPricesCalculatorInterface $prices,
        private readonly AvailabilityCheckerInterface $availability,
        private readonly CacheManager $images,
        private readonly RouterInterface $router,
    ) {
    }

    public function summary(ProductInterface $product): Product
    {
        $locale = $this->locale();
        $translation = $product->getTranslation($locale);
        $variants = $this->enabledVariants($product);
        [$price, $original, $inStock] = $this->familyFigures($variants);
        $effectivelySimple = $this->isEffectivelySimple($product);
        [$rating, $reviewCount] = $this->rating($product);

        return new Product(
            productId: (string) $product->getCode(),
            title: (string) $translation->getName(),
            price: $price,
            currency: $this->currency(),
            originalPrice: $original,
            brand: $this->brand($product, $locale),
            imageUrl: $this->imageUrl($product),
            url: $this->productUrl((string) $translation->getSlug()),
            category: $this->rootCategory($product->getMainTaxon(), $locale),
            attributes: $this->attributes($product, $locale, 6),
            inStock: $inStock,
            shortDescription: $this->clip($translation->getShortDescription(), 240),
            options: $effectivelySimple ? [] : $this->options($product, $variants, $locale),
            // The only variant's values, so the model can tell them without asking.
            optionValues: $effectivelySimple && isset($variants[0]) ? $this->optionValues($variants[0], $locale) : [],
            rating: $rating,
            reviewCount: $reviewCount,
            // A store measures by variant: the only one's code when it is not the product's.
            variantCode: $effectivelySimple && isset($variants[0]) && $variants[0]->getCode() !== $product->getCode() ? $variants[0]->getCode() : null,
            imagePath: $this->image($product)?->getPath(),
        );
    }

    public function details(ProductInterface $product): ProductDetails
    {
        $locale = $this->locale();
        $translation = $product->getTranslation($locale);
        $summary = $this->summary($product);

        $variants = [];
        if (!$this->isEffectivelySimple($product)) {
            foreach ($this->enabledVariants($product) as $variant) {
                $variants[] = $this->variant($variant, $summary, $locale);
            }
        }

        return new ProductDetails(
            product: $summary,
            longDescription: $this->clip(strip_tags((string) $translation->getDescription()), 1500),
            specs: $this->attributes($product, $locale, 30),
            variants: $variants,
        );
    }

    /** A family's variant, with its own price and stock and the family in variant_of. */
    public function variant(ProductVariantInterface $variant, Product $family, ?string $locale = null): Product
    {
        $locale ??= $this->locale();
        $channel = $this->channel();

        $optionValues = $this->optionValues($variant, $locale);
        $name = $variant->getTranslation($locale)->getName();

        return new Product(
            productId: (string) $variant->getCode(),
            title: $family->title . ((null !== $name && '' !== $name && $name !== $family->title) ? ' — ' . $name : ''),
            price: $this->money($this->prices->calculate($variant, ['channel' => $channel])),
            currency: $family->currency,
            originalPrice: $this->originalPrice($variant, $channel),
            brand: $family->brand,
            imageUrl: $family->imageUrl,
            url: $family->url,
            category: $family->category,
            inStock: $this->availability->isStockAvailable($variant),
            optionValues: $optionValues,
            variantOf: $family->productId,
            rating: $family->rating,
            reviewCount: $family->reviewCount,
            imagePath: $family->imagePath,
        );
    }

    /**
     * The average of the accepted reviews and how many there are; none without reviews.
     *
     * @return array{0: float|null, 1: int|null}
     */
    private function rating(ProductInterface $product): array
    {
        $count = $product->getAcceptedReviews()->count();

        return 0 === $count ? [null, null] : [round((float) $product->getAverageRating(), 1), $count];
    }

    /** Simple, or a family with a single enabled variant: there is nothing to choose. */
    public function isEffectivelySimple(ProductInterface $product): bool
    {
        return $product->isSimple() || 1 === \count($this->enabledVariants($product));
    }

    /** @return array<string, string> */
    public function optionValues(ProductVariantInterface $variant, string $locale): array
    {
        $values = [];
        /** @var ProductOptionValueInterface $value */
        foreach ($variant->getOptionValues() as $value) {
            $values[(string) $value->getOption()?->getTranslation($locale)->getName()] = (string) $value->getTranslation($locale)->getValue();
        }

        return $values;
    }

    /** @return list<ProductVariantInterface> */
    public function enabledVariants(ProductInterface $product): array
    {
        $channel = $this->channel();
        $variants = [];
        /** @var ProductVariantInterface $variant */
        foreach ($product->getEnabledVariants() as $variant) {
            if ($variant->hasChannelPricingForChannel($channel)) {
                $variants[] = $variant;
            }
        }

        return $variants;
    }

    public function locale(): string
    {
        return $this->localeContext->getLocaleCode();
    }

    /**
     * @param list<ProductVariantInterface> $variants
     *
     * @return array{0: float, 1: float|null, 2: bool}
     */
    private function familyFigures(array $variants): array
    {
        $channel = $this->channel();
        $cheapest = null;
        $cheapestOriginal = null;
        $cheapestInStock = null;
        $cheapestInStockOriginal = null;
        $anyInStock = false;

        foreach ($variants as $variant) {
            $price = $this->prices->calculate($variant, ['channel' => $channel]);
            $inStock = $this->availability->isStockAvailable($variant);
            $anyInStock = $anyInStock || $inStock;
            if (null === $cheapest || $price < $cheapest) {
                $cheapest = $price;
                $cheapestOriginal = $this->originalPrice($variant, $channel);
            }
            if ($inStock && (null === $cheapestInStock || $price < $cheapestInStock)) {
                $cheapestInStock = $price;
                $cheapestInStockOriginal = $this->originalPrice($variant, $channel);
            }
        }

        // "From" is the cheapest in-stock variant; with no stock, the cheapest overall.
        return null !== $cheapestInStock
            ? [$this->money($cheapestInStock), $cheapestInStockOriginal, true]
            : [$this->money($cheapest ?? 0), $cheapestOriginal, $anyInStock];
    }

    private function originalPrice(ProductVariantInterface $variant, ChannelInterface $channel): ?float
    {
        $original = $this->prices->calculateOriginal($variant, ['channel' => $channel]);
        $current = $this->prices->calculate($variant, ['channel' => $channel]);

        return $original > $current ? $this->money($original) : null;
    }

    /**
     * @param list<ProductVariantInterface> $variants
     *
     * @return array<string, list<string>>
     */
    private function options(ProductInterface $product, array $variants, string $locale): array
    {
        $options = [];
        foreach ($product->getOptions() as $option) {
            $options[(string) $option->getTranslation($locale)->getName()] = [];
        }
        foreach ($variants as $variant) {
            /** @var ProductOptionValueInterface $value */
            foreach ($variant->getOptionValues() as $value) {
                $name = (string) $value->getOption()?->getTranslation($locale)->getName();
                $text = (string) $value->getTranslation($locale)->getValue();
                if (!\in_array($text, $options[$name] ?? [], true)) {
                    $options[$name][] = $text;
                }
            }
        }

        return array_filter($options, static fn (array $values): bool => [] !== $values);
    }

    /** @return array<string, string> */
    private function attributes(ProductInterface $product, string $locale, int $max): array
    {
        /** @var list<AttributeValueInterface> $values */
        $values = $product->getAttributesByLocale($locale, $locale)->getValues();
        // In the product page's order, so the store picks which ones come first.
        usort($values, static fn (AttributeValueInterface $a, AttributeValueInterface $b): int => ($a->getAttribute()?->getPosition() ?? \PHP_INT_MAX) <=> ($b->getAttribute()?->getPosition() ?? \PHP_INT_MAX));

        $attributes = [];
        foreach ($values as $value) {
            $text = $this->attributeText($value, $locale);
            if (null === $text || '' === $text) {
                continue;
            }
            $attributes[(string) $value->getName()] = $this->clip($text, 120) ?? '';
            if (\count($attributes) >= $max) {
                break;
            }
        }

        return $attributes;
    }

    public function attributeText(AttributeValueInterface $value, string $locale): ?string
    {
        $raw = $value->getValue();
        if (null === $raw) {
            return null;
        }
        if (\is_bool($raw)) {
            return $raw ? 'yes' : 'no';
        }
        if (\is_array($raw)) {
            // A select stores keys; the labels live in the attribute's configuration.
            $choices = $value->getAttribute()?->getConfiguration()['choices'] ?? [];
            $texts = [];
            foreach ($raw as $key) {
                $choice = \is_array($choices) && \is_scalar($key) ? ($choices[Scalar::string($key)] ?? null) : null;
                $texts[] = \is_array($choice) ? Scalar::string($choice[$locale] ?? reset($choice)) : Scalar::string($key);
            }

            return implode(', ', $texts);
        }
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        return strip_tags(Scalar::string($raw));
    }

    private function brand(ProductInterface $product, string $locale): ?string
    {
        /** @var AttributeValueInterface $value */
        foreach ($product->getAttributesByLocale($locale, $locale) as $value) {
            if ('brand' === $value->getCode()) {
                return $this->attributeText($value, $locale);
            }
        }

        return null;
    }

    /** A taxon's category: its level-1 ancestor within its own tree. */
    public function rootCategory(?TaxonInterface $taxon, string $locale): ?string
    {
        if (null === $taxon) {
            return null;
        }
        if (self::ROOT_CATEGORY_LEVEL === $taxon->getLevel()) {
            return $taxon->getTranslation($locale)->getName();
        }
        foreach ($taxon->getAncestors() as $ancestor) {
            if (self::ROOT_CATEGORY_LEVEL === $ancestor->getLevel()) {
                return $ancestor->getTranslation($locale)->getName();
            }
        }

        return null;
    }

    private function imageUrl(ProductInterface $product): ?string
    {
        $path = $this->image($product)?->getPath();

        return null === $path ? null : $this->images->getBrowserPath($path, self::IMAGE_FILTER);
    }

    private function image(ProductInterface $product): ?ImageInterface
    {
        $image = $product->getImagesByType('thumbnail')->first() ?: $product->getImages()->first();

        return false === $image || null === $image->getPath() ? null : $image;
    }

    private function productUrl(string $slug): ?string
    {
        // Absolute: a channel sends it as it is, away from the shop's pages.
        return '' === $slug ? null : $this->router->generate('sylius_shop_product_show', ['slug' => $slug], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function channel(): ChannelInterface
    {
        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        return $channel;
    }

    private function currency(): string
    {
        return (string) $this->channel()->getBaseCurrency()?->getCode();
    }

    private function money(int $minorUnits): float
    {
        return round($minorUnits / 100, 2);
    }

    private function clip(?string $text, int $max): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');
        if ('' === $text) {
            return null;
        }

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
    }
}
