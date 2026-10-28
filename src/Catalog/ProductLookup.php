<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Catalog;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Core\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Product\Model\ProductAttributeInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Shared by the catalog readers, whatever ranks the results: details by id, resolving the
 * model's category to a taxon and its attribute names to codes, and the catalog's category list.
 */
final class ProductLookup
{
    private const CATEGORIES_TTL = 3600;

    /**
     * @param ProductRepositoryInterface<ProductInterface>               $products
     * @param ProductVariantRepositoryInterface<ProductVariantInterface> $variants
     */
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductVariantRepositoryInterface $variants,
        private readonly ProductMapper $mapper,
        private readonly TextFolder $text,
        private readonly CacheInterface $cache,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** A product's record or, for a variant id, that variant with its family. */
    public function details(string $productId): ?ProductDetails
    {
        $product = $this->products->findOneByCode($productId);
        if ($product instanceof ProductInterface && $product->isEnabled()) {
            return $this->mapper->details($product);
        }

        $variant = $this->variants->findOneBy(['code' => $productId]);
        if (!$variant instanceof ProductVariantInterface || !$variant->isEnabled()) {
            return null;
        }
        /** @var ProductInterface $family */
        $family = $variant->getProduct();
        $familyDetails = $this->mapper->details($family);
        if ($this->mapper->isEffectivelySimple($family)) {
            return $familyDetails;
        }

        return new ProductDetails(
            product: $this->mapper->variant($variant, $familyDetails->product),
            longDescription: $familyDetails->longDescription,
            specs: $familyDetails->specs,
        );
    }

    /**
     * Categories in use: the level-1 ancestor, within its own tree, of each enabled product's
     * main taxon. It goes in the prompt, so it is cached for an hour.
     *
     * @return list<string>
     */
    public function rootCategories(): array
    {
        $locale = $this->mapper->locale();

        return $this->cache->get('shopping_assistant.root_categories.' . $locale, function (ItemInterface $item) use ($locale): array {
            $item->expiresAfter(self::CATEGORIES_TTL);

            /** @var list<TaxonInterface> $mainTaxons */
            $mainTaxons = $this->entityManager->createQueryBuilder()
                ->select('t')
                ->from(TaxonInterface::class, 't')
                ->andWhere(\sprintf('t.id IN (SELECT IDENTITY(p.mainTaxon) FROM %s p WHERE p.enabled = true)', ProductInterface::class))
                ->getQuery()
                ->getResult();

            $categories = [];
            foreach ($mainTaxons as $taxon) {
                $name = $this->mapper->rootCategory($taxon, $locale);
                if (null !== $name && '' !== $name) {
                    $categories[$name] = true;
                }
            }
            $categories = array_keys($categories);
            sort($categories, \SORT_LOCALE_STRING);

            return $categories;
        });
    }

    /**
     * A category's taxon by name (ignoring case, accents and punctuation) or code; null if none.
     */
    public function taxon(?string $category): ?TaxonInterface
    {
        if (null === $category || '' === $category) {
            return null;
        }

        // Names are compared folded in PHP: `LIKE` can't skip punctuation ("Arts, Crafts & Sewing"),
        // and a store has a few hundred taxons at most.
        $wanted = $this->text->fold($category);
        /** @var list<TaxonInterface> $matches */
        $matches = [];
        /** @var TaxonInterface $taxon */
        foreach ($this->taxonsWithTranslations() as $taxon) {
            if ($taxon->getCode() === $category || $this->text->fold((string) $taxon->getTranslation($this->mapper->locale())->getName()) === $wanted) {
                $matches[] = $taxon;
            }
        }

        // A name can repeat across trees (e.g. a marketing tree): the highest wins and, at equal
        // level, the one with the larger subtree.
        usort($matches, static fn (TaxonInterface $a, TaxonInterface $b): int => (($a->getLevel() ?? 99) <=> ($b->getLevel() ?? 99))
            ?: ((($b->getRight() ?? 0) - ($b->getLeft() ?? 0)) <=> (($a->getRight() ?? 0) - ($a->getLeft() ?? 0))));

        return $matches[0] ?? null;
    }

    /**
     * An attribute's code by its name on the product page (ignoring case, accents and
     * punctuation) or by its code; null if none. Cached for an hour, like the categories.
     */
    public function attributeCode(string $name): ?string
    {
        $locale = $this->mapper->locale();
        /** @var array<string, string> $codes */
        $codes = $this->cache->get('shopping_assistant.attribute_codes.' . $locale, function (ItemInterface $item) use ($locale): array {
            $item->expiresAfter(self::CATEGORIES_TTL);

            /** @var list<ProductAttributeInterface> $attributes */
            $attributes = $this->entityManager->createQueryBuilder()
                ->select('o', 't')
                ->from(ProductAttributeInterface::class, 'o')
                ->leftJoin('o.translations', 't')
                ->getQuery()
                ->getResult();

            $codes = [];
            foreach ($attributes as $attribute) {
                $code = (string) $attribute->getCode();
                $codes[$this->text->fold((string) $attribute->getTranslation($locale)->getName())] ??= $code;
                $codes[$this->text->fold($code)] = $code;
            }

            return $codes;
        });

        return $codes[$this->text->fold($name)] ?? null;
    }

    /** @return list<TaxonInterface> */
    private function taxonsWithTranslations(): array
    {
        /** @var list<TaxonInterface> $taxons */
        $taxons = $this->entityManager->createQueryBuilder()
            ->select('o', 't')
            ->from(TaxonInterface::class, 'o')
            ->leftJoin('o.translations', 't')
            ->getQuery()
            ->getResult();

        return $taxons;
    }
}
