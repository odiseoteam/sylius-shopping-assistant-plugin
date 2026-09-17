<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Doctrine\ORM\EntityManagerInterface;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Odiseo\SyliusShoppingAssistantPlugin\Search\TextFolder;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Core\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Lo que comparten los lectores de catálogo, sea cual sea el motor que ordena: la ficha por
 * id, la resolución del rubro que escribe el modelo al taxón y la lista de rubros del catálogo.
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

    /** La ficha de un producto o, con el id de una variante, esa variante con su familia como registro. */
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
        if ($family->isSimple()) {
            return $familyDetails;
        }

        return new ProductDetails(
            product: $this->mapper->variant($variant, $familyDetails->product),
            longDescription: $familyDetails->longDescription,
            specs: $familyDetails->specs,
        );
    }

    /**
     * Los rubros en uso: la categoría raíz (nivel 1, dentro de su propio árbol) del taxón
     * principal de cada producto habilitado. Es dato del catálogo, no una constante, y va al
     * prompt: se cachea una hora para que cada request no recorra el árbol.
     *
     * @return list<string>
     */
    public function rootCategories(): array
    {
        $locale = $this->mapper->locale();

        return $this->cache->get('shopping_assistant.root_categories.'.$locale, function (ItemInterface $item) use ($locale): array {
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
     * El taxón de un rubro por nombre (sin distinguir mayúsculas, acentos ni puntuación) o
     * por código; null si no hay.
     */
    public function taxon(?string $category): ?TaxonInterface
    {
        if (null === $category || '' === $category) {
            return null;
        }

        // Los nombres se comparan plegados en PHP: un `LIKE` no absorbe la puntuación
        // ("Arte, Librería y Mercería") y los taxones de una tienda son unos cientos.
        $wanted = $this->text->fold($category);
        /** @var list<TaxonInterface> $matches */
        $matches = [];
        /** @var TaxonInterface $taxon */
        foreach ($this->taxonsWithTranslations() as $taxon) {
            if ($taxon->getCode() === $category || $this->text->fold((string) $taxon->getTranslation($this->mapper->locale())->getName()) === $wanted) {
                $matches[] = $taxon;
            }
        }

        // Un nombre se repite entre árboles (el de marketing duplica rubros del catálogo): gana
        // el más alto y, a igual nivel, el de subárbol más grande, que es el del catálogo.
        usort($matches, static fn (TaxonInterface $a, TaxonInterface $b): int => (($a->getLevel() ?? 99) <=> ($b->getLevel() ?? 99))
            ?: ((($b->getRight() ?? 0) - ($b->getLeft() ?? 0)) <=> (($a->getRight() ?? 0) - ($a->getLeft() ?? 0))));

        return $matches[0] ?? null;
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
