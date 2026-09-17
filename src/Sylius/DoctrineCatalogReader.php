<?php

declare(strict_types=1);

namespace Odiseo\SyliusShoppingAssistantPlugin\Sylius;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Odiseo\SyliusShoppingAssistantPlugin\Model\ProductDetails;
use Odiseo\SyliusShoppingAssistantPlugin\Model\SearchFilters;
use Odiseo\SyliusShoppingAssistantPlugin\Port\CatalogReader;
use Odiseo\SyliusShoppingAssistantPlugin\Search\TextFolder;
use Sylius\Component\Attribute\Model\AttributeValueInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductTaxonInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Product\Model\ProductAttributeValueInterface;

/**
 * Lector por defecto: sólo Doctrine, sin motor de búsqueda, para que el plugin corra en un
 * Sylius vanilla. La base preselecciona (cada término tiene que aparecer en nombre,
 * descripciones, atributos o valores de opción de la traducción) y PHP ordena: nombre pesa 3,
 * marca 2, el resto 1, y un término que la base dejó pasar de más se descarta acá.
 *
 * Insensible a mayúsculas y acentos vía `TextFolder`; sin tolerancia a errores de tipeo. El tope de
 * candidatos (por id) acota el costo del ranking y del filtro de atributos, que corren en PHP: en
 * una consulta muy amplia (cientos de matches) el orden es sobre esa muestra.
 */
final class DoctrineCatalogReader implements CatalogReader
{
    private const MAX_CANDIDATES = 200;
    private const MAX_MINOR_UNITS = 2_147_483_647;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ChannelContextInterface $channelContext,
        private readonly ProductMapper $mapper,
        private readonly ProductLookup $lookup,
        private readonly TextFolder $text,
    ) {
    }

    public function search(string $query, SearchFilters $filters, int $limit): array
    {
        $locale = $this->mapper->locale();
        $terms = $this->text->words($query);

        $qb = $this->candidates($terms, $filters, $locale);
        if (null === $qb) {
            return [];
        }
        /** @var list<int> $ids */
        $ids = array_map('intval', array_column($qb->getQuery()->getScalarResult(), 'id'));
        if ([] === $ids) {
            return [];
        }

        $optionValues = [] === $terms ? [] : $this->optionValues($ids, $locale);
        $scored = [];
        foreach ($this->load($ids) as $product) {
            if (!$this->matchesAttributes($product, $filters->attributes, $locale)) {
                continue;
            }
            $score = $this->score($product, $terms, $locale, $optionValues[(int) $product->getId()] ?? '');
            if (null !== $score) {
                $scored[(int) $product->getId()] = [$score, $product];
            }
        }

        if ('relevance' === $filters->sort) {
            uasort($scored, static fn (array $a, array $b): int => $b[0] <=> $a[0] ?: $a[1]->getId() <=> $b[1]->getId());
        } else {
            $prices = $this->cheapestPrices(array_keys($scored));
            $direction = 'price_desc' === $filters->sort ? -1 : 1;
            uasort($scored, static fn (array $a, array $b): int => $direction * (($prices[$a[1]->getId()] ?? \PHP_INT_MAX) <=> ($prices[$b[1]->getId()] ?? \PHP_INT_MAX)));
        }

        $results = [];
        foreach (\array_slice($scored, 0, $limit) as [, $product]) {
            $results[] = $this->mapper->summary($product);
        }

        return $results;
    }

    public function details(string $productId): ?ProductDetails
    {
        return $this->lookup->details($productId);
    }

    public function rootCategories(): array
    {
        return $this->lookup->rootCategories();
    }

    /**
     * Los ids que pasan el prefiltro, o null cuando el rubro pedido no existe.
     *
     * @param list<string> $terms
     */
    private function candidates(array $terms, SearchFilters $filters, string $locale): ?QueryBuilder
    {
        $channel = $this->channel();
        $qb = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT p.id')
            ->from(ProductInterface::class, 'p')
            ->innerJoin('p.translations', 't', 'WITH', 't.locale = :locale')
            ->innerJoin('p.channels', 'c')
            ->andWhere('p.enabled = true')
            ->andWhere('c = :channel')
            ->setParameter('locale', $locale)
            ->setParameter('channel', $channel)
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(self::MAX_CANDIDATES);

        foreach ($terms as $i => $term) {
            $qb->andWhere(\sprintf(
                'LOWER(t.name) LIKE :t%1$d OR LOWER(t.shortDescription) LIKE :t%1$d OR LOWER(t.description) LIKE :t%1$d'
                .' OR EXISTS (SELECT av%1$d.id FROM %2$s av%1$d WHERE av%1$d.subject = p AND LOWER(av%1$d.text) LIKE :t%1$d)'
                .' OR EXISTS (SELECT ov%1$d.id FROM %3$s v%1$d JOIN v%1$d.optionValues ov%1$d JOIN ov%1$d.translations ovt%1$d WHERE v%1$d.product = p AND LOWER(ovt%1$d.value) LIKE :t%1$d)',
                $i,
                ProductAttributeValueInterface::class,
                ProductVariantInterface::class,
            ))->setParameter('t'.$i, $this->text->likePattern($term));
        }

        if (null !== $filters->category && '' !== $filters->category) {
            $taxon = $this->lookup->taxon($filters->category);
            if (null === $taxon) {
                return null;
            }
            $qb->andWhere(\sprintf(
                'EXISTS (SELECT pt.id FROM %s pt JOIN pt.taxon tx WHERE pt.product = p AND tx.root = :root AND tx.left >= :left AND tx.right <= :right)',
                ProductTaxonInterface::class,
            ))
                ->setParameter('root', $taxon->getRoot())
                ->setParameter('left', $taxon->getLeft())
                ->setParameter('right', $taxon->getRight());
        }

        if (null !== $filters->minPrice || null !== $filters->maxPrice) {
            $qb->andWhere(\sprintf(
                'EXISTS (SELECT pv.id FROM %s pv JOIN pv.channelPricings cp WHERE pv.product = p AND pv.enabled = true AND cp.channelCode = :channelCode AND cp.price >= :minPrice AND cp.price <= :maxPrice)',
                ProductVariantInterface::class,
            ))
                ->setParameter('channelCode', $channel->getCode())
                ->setParameter('minPrice', (int) round(($filters->minPrice ?? 0) * 100))
                ->setParameter('maxPrice', null !== $filters->maxPrice ? (int) round($filters->maxPrice * 100) : self::MAX_MINOR_UNITS);
        }

        return $qb;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<ProductInterface>
     */
    private function load(array $ids): array
    {
        /** @var list<ProductInterface> $products */
        $products = $this->entityManager->createQueryBuilder()
            ->select('p', 't', 'av', 'a')
            ->from(ProductInterface::class, 'p')
            ->leftJoin('p.translations', 't')
            ->leftJoin('p.attributes', 'av')
            ->leftJoin('av.attribute', 'a')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        return $products;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, int> id del producto → precio más bajo del canal, en centavos
     */
    private function cheapestPrices(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /** @var list<array{pid: int|string, price: int|string}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(v.product) AS pid', 'MIN(cp.price) AS price')
            ->from(ProductVariantInterface::class, 'v')
            ->innerJoin('v.channelPricings', 'cp')
            ->andWhere('v.product IN (:ids)')
            ->andWhere('v.enabled = true')
            ->andWhere('cp.channelCode = :channelCode')
            ->groupBy('v.product')
            ->setParameter('ids', $ids)
            ->setParameter('channelCode', $this->channel()->getCode())
            ->getQuery()
            ->getScalarResult();

        $prices = [];
        foreach ($rows as $row) {
            $prices[(int) $row['pid']] = (int) $row['price'];
        }

        return $prices;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, string> id del producto → sus valores de opción en uso, como texto
     */
    private function optionValues(array $ids, string $locale): array
    {
        /** @var list<array{pid: int|string, value: string|null}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(v.product) AS pid', 'ovt.value AS value')
            ->from(ProductVariantInterface::class, 'v')
            ->innerJoin('v.optionValues', 'ov')
            ->innerJoin('ov.translations', 'ovt', 'WITH', 'ovt.locale = :locale')
            ->andWhere('v.product IN (:ids)')
            ->setParameter('ids', $ids)
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getScalarResult();

        $texts = [];
        foreach ($rows as $row) {
            $texts[(int) $row['pid']] = ($texts[(int) $row['pid']] ?? '').' '.$row['value'];
        }

        return $texts;
    }

    /**
     * Puntaje del producto para los términos, o null si alguno no aparece en ningún lado.
     *
     * @param list<string> $terms
     */
    private function score(ProductInterface $product, array $terms, string $locale, string $optionValues): ?int
    {
        $translation = $product->getTranslation($locale);
        $name = $this->text->words((string) $translation->getName());
        $brand = [];
        $other = [];
        /** @var AttributeValueInterface $value */
        foreach ($product->getAttributesByLocale($locale, $locale) as $value) {
            $text = $this->mapper->attributeText($value, $locale) ?? '';
            if ('brand' === $value->getCode()) {
                $brand = $this->text->words($text);
            } else {
                array_push($other, ...$this->text->words($text));
            }
        }
        array_push($other, ...$this->text->words($optionValues.' '.strip_tags((string) $translation->getShortDescription().' '.$translation->getDescription())));

        $score = 0;
        foreach ($terms as $term) {
            if ($this->hasPrefix($name, $term)) {
                $score += \in_array($term, $name, true) ? 4 : 3;
            } elseif ($this->hasPrefix($brand, $term)) {
                $score += 2;
            } elseif ($this->hasPrefix($other, $term)) {
                ++$score;
            } else {
                return null;
            }
        }

        return $score;
    }

    /** @param array<string, string> $wanted */
    private function matchesAttributes(ProductInterface $product, array $wanted, string $locale): bool
    {
        foreach ($wanted as $name => $value) {
            $name = $this->text->fold($name);
            $value = $this->text->fold($value);
            $found = false;
            /** @var AttributeValueInterface $attribute */
            foreach ($product->getAttributesByLocale($locale, $locale) as $attribute) {
                if ($name !== $this->text->fold((string) $attribute->getCode()) && $name !== $this->text->fold((string) $attribute->getName())) {
                    continue;
                }
                if (str_contains($this->text->fold($this->mapper->attributeText($attribute, $locale) ?? ''), $value)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }

        return true;
    }

    /** @param list<string> $words */
    private function hasPrefix(array $words, string $term): bool
    {
        foreach ($words as $word) {
            if (str_starts_with($word, $term)) {
                return true;
            }
        }

        return false;
    }

    private function channel(): ChannelInterface
    {
        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        return $channel;
    }
}
